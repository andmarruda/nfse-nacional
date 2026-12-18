<?php

declare(strict_types=1);

namespace Andmarruda\NfseNacional\Tests\Unidade;

use Andmarruda\NfseNacional\Dominio\Certificado\Certificado;
use Andmarruda\NfseNacional\Dominio\Enums\MetodoHttp;
use Andmarruda\NfseNacional\Dominio\Erros\ErroDeConfiguracao;
use Andmarruda\NfseNacional\Dominio\Erros\FalhaDeTransporte;
use Andmarruda\NfseNacional\Dominio\Erros\LimiteDeRequisicoes;
use Andmarruda\NfseNacional\Dominio\Operacoes\Operacao;
use Andmarruda\NfseNacional\Dominio\Transporte\Requisicao;
use Andmarruda\NfseNacional\Infra\Http\TransporteGuzzle;
use Andmarruda\NfseNacional\Tests\Apoio\CertificadoDeTeste;
use GuzzleHttp\Exception\ConnectException;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\Psr7\Request;
use GuzzleHttp\Psr7\Response;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\RequestInterface;

final class TransporteGuzzleTest extends TestCase
{
    private Certificado $certificado;

    /** @var array<array-key, mixed> */
    private array $opcoes = [];

    private ?RequestInterface $enviada = null;

    private string $arquivoDoCertificado = '';

    private string $arquivoDaChave = '';

    protected function setUp(): void
    {
        $teste = CertificadoDeTeste::gerar();
        $this->certificado = Certificado::dePfx($teste->pfx, $teste->senha);
    }

    /**
     * @param  list<Response|\Throwable|callable>  $respostas
     */
    private function transporte(array $respostas): TransporteGuzzle
    {
        /** @param array<string, mixed> $opcoes */
        $espiao = function (RequestInterface $requisicao, array $opcoes) use (&$respostas) {
            $this->opcoes = $opcoes;
            $this->enviada = $requisicao;
            $this->assertIsString($opcoes['cert']);
            $this->assertIsString($opcoes['ssl_key']);
            $this->arquivoDoCertificado = $opcoes['cert'];
            $this->arquivoDaChave = $opcoes['ssl_key'];
            $this->assertFileExists($this->arquivoDoCertificado);
            $this->assertFileExists($this->arquivoDaChave);
            $this->assertSame('0600', substr(sprintf('%o', fileperms($this->arquivoDaChave)), -4));
            $this->assertStringContainsString('PRIVATE KEY', (string) file_get_contents($this->arquivoDaChave));

            $proximo = array_shift($respostas) ?? new Response(200);

            return $proximo instanceof \Throwable ? \GuzzleHttp\Promise\Create::rejectionFor($proximo) : \GuzzleHttp\Promise\Create::promiseFor($proximo);
        };

        return new TransporteGuzzle(handler: new MockHandler([$espiao, $espiao, $espiao]));
    }

    private function enviada(): RequestInterface
    {
        return $this->enviada ?? throw new \LogicException('Nenhuma requisição foi enviada.');
    }

    private function get(?Operacao $operacao = null): Requisicao
    {
        return new Requisicao(MetodoHttp::Get, 'https://sefin.exemplo.invalid/nfse/123', operacao: $operacao, correlacao: 'abc123');
    }

    private function post(): Requisicao
    {
        return new Requisicao(MetodoHttp::Post, 'https://sefin.exemplo.invalid/nfse', corpo: '{"dpsXmlGZipB64":"x"}', operacao: Operacao::SefinEmitir, correlacao: 'abc123');
    }

    public function test_sucesso_envia_mtls_http11_e_verificacao_ligada(): void
    {
        $resposta = $this->transporte([new Response(200, ['Content-Type' => 'application/json'], '{"ok":true}')])->enviar($this->get(), $this->certificado);

        $this->assertSame(200, $resposta->status);
        $this->assertSame(['ok' => true], $resposta->json());
        $this->assertSame('1.1', $this->enviada()->getProtocolVersion());
        $this->assertTrue($this->opcoes['verify']);
        $this->assertFalse($this->opcoes['allow_redirects']);
    }

    public function test_post_envia_corpo_json(): void
    {
        $this->transporte([new Response(201, [], '{}')])->enviar($this->post(), $this->certificado);

        $this->assertSame('{"dpsXmlGZipB64":"x"}', (string) $this->enviada()->getBody());
        $this->assertSame('application/json', $this->enviada()->getHeaderLine('Content-Type'));
        $this->assertSame('application/json', $this->enviada()->getHeaderLine('Accept'));
    }

    public function test_4xx_com_json_volta_como_resposta(): void
    {
        $resposta = $this->transporte([new Response(400, [], '{"erros":[{"Codigo":"E0625","Descricao":"x"}]}')])->enviar($this->post(), $this->certificado);

        $this->assertSame(400, $resposta->status);
        $this->assertFalse($resposta->sucesso());
        $this->assertNotNull($resposta->json());
        $this->assertStringContainsString('E0625', $resposta->corpo);
    }

    public function test_corpo_text_plain_com_json_e_lido_como_json(): void
    {
        $resposta = $this->transporte([new Response(200, ['Content-Type' => 'text/plain'], '{"a":1}')])->enviar($this->get(), $this->certificado);

        $this->assertSame(['a' => 1], $resposta->json());
        $this->assertSame('text/plain', $resposta->cabecalho('Content-Type'));
    }

    public function test_429_com_html(): void
    {
        try {
            $this->transporte([new Response(429, ['Retry-After' => '7'], '<html><body>Too Many Requests</body></html>')])->enviar($this->get(), $this->certificado);
            $this->fail('Deveria lançar.');
        } catch (LimiteDeRequisicoes $e) {
            $this->assertSame(7, $e->retryAfter);
            $this->assertTrue($e->seguroRepetir());
            $this->assertSame('abc123', $e->correlacao());
            $this->assertSame(429, $e->contexto()['status']);
        }
    }

    public function test_429_sem_retry_after(): void
    {
        try {
            $this->transporte([new Response(429, [], '<html/>')])->enviar($this->get(), $this->certificado);
            $this->fail('Deveria lançar.');
        } catch (LimiteDeRequisicoes $e) {
            $this->assertNull($e->retryAfter);
        }
    }

    public function test_5xx_em_get_e_repetivel_so_para_502_503_504(): void
    {
        foreach ([500 => false, 502 => true, 503 => true, 504 => true] as $status => $repetivel) {
            try {
                $this->transporte([new Response($status, [], 'erro')])->enviar($this->get(), $this->certificado);
                $this->fail('Deveria lançar.');
            } catch (FalhaDeTransporte $e) {
                $this->assertSame($status, $e->status);
                $this->assertSame($repetivel, $e->seguroRepetir(), "status {$status}");
            }
        }
    }

    public function test_5xx_em_post_nunca_e_repetivel(): void
    {
        try {
            $this->transporte([new Response(503, [], 'erro')])->enviar($this->post(), $this->certificado);
            $this->fail('Deveria lançar.');
        } catch (FalhaDeTransporte $e) {
            $this->assertFalse($e->seguroRepetir());
        }
    }

    public function test_timeout_em_get_e_repetivel_e_em_post_nao(): void
    {
        $timeout = new ConnectException('cURL error 28: Operation timed out after 30001 milliseconds', new Request('GET', 'https://x.invalid'));

        try {
            $this->transporte([$timeout])->enviar($this->get(), $this->certificado);
            $this->fail('Deveria lançar.');
        } catch (FalhaDeTransporte $e) {
            $this->assertTrue($e->seguroRepetir());
            $this->assertStringContainsString('Tempo esgotado', $e->getMessage());
            $this->assertNull($e->status);
        }

        try {
            $this->transporte([$timeout])->enviar($this->post(), $this->certificado);
            $this->fail('Deveria lançar.');
        } catch (FalhaDeTransporte $e) {
            $this->assertFalse($e->seguroRepetir());
        }
    }

    public function test_mensagem_de_erro_nao_expoe_caminho_do_arquivo_temporario(): void
    {
        $transporte = new TransporteGuzzle(handler: new MockHandler([
            /** @param array<string, mixed> $opcoes */
            function (RequestInterface $requisicao, array $opcoes) {
                $erro = new ConnectException('cURL error 58: unable to set private key file: ' . (is_string($opcoes['ssl_key']) ? $opcoes['ssl_key'] : ''), $requisicao);

                return \GuzzleHttp\Promise\Create::rejectionFor($erro);
            },
        ]));

        try {
            $transporte->enviar($this->get(), $this->certificado);
            $this->fail('Deveria lançar.');
        } catch (FalhaDeTransporte $e) {
            $this->assertStringContainsString('[certificado]', $e->getMessage());
            $this->assertStringNotContainsString(sys_get_temp_dir() . '/nfse-', $e->getMessage());
        }
    }

    public function test_arquivos_temporarios_somem_no_sucesso_e_na_falha(): void
    {
        $this->transporte([new Response(200)])->enviar($this->get(), $this->certificado);
        $this->assertFileDoesNotExist($this->arquivoDoCertificado);
        $this->assertFileDoesNotExist($this->arquivoDaChave);

        try {
            $this->transporte([new Response(503)])->enviar($this->get(), $this->certificado);
        } catch (FalhaDeTransporte) {
            // esperado
        }
        $this->assertFileDoesNotExist($this->arquivoDoCertificado);
        $this->assertFileDoesNotExist($this->arquivoDaChave);

        try {
            $this->transporte([new \RuntimeException('boom')])->enviar($this->get(), $this->certificado);
        } catch (\Throwable) {
            // esperado
        }
        $this->assertFileDoesNotExist($this->arquivoDoCertificado);
        $this->assertFileDoesNotExist($this->arquivoDaChave);
    }

    public function test_certificado_expirado_falha_antes_de_qualquer_requisicao(): void
    {
        $teste = CertificadoDeTeste::gerar(dias: -1);
        $expirado = Certificado::dePfx($teste->pfx, $teste->senha);
        $chamou = false;
        $transporte = new TransporteGuzzle(handler: new MockHandler([function () use (&$chamou) {
            $chamou = true;

            return new Response(200);
        }]));

        try {
            $transporte->enviar($this->get(), $expirado);
            $this->fail('Deveria lançar.');
        } catch (\Andmarruda\NfseNacional\Dominio\Erros\CertificadoInvalido) {
            $this->assertFalse($chamou);
        }
    }

    public function test_ca_bundle_inexistente(): void
    {
        $this->expectException(ErroDeConfiguracao::class);
        new TransporteGuzzle(caBundle: '/nao/existe.pem');
    }

    public function test_ca_bundle_proprio_substitui_o_do_sistema_mas_nunca_desliga_a_verificacao(): void
    {
        $bundle = (string) tempnam(sys_get_temp_dir(), 'ca');
        file_put_contents($bundle, $this->certificado->certificadoPem());

        try {
            $transporte = new TransporteGuzzle(caBundle: $bundle, handler: new MockHandler([/** @param array<string, mixed> $opcoes */ function (RequestInterface $r, array $opcoes) {
                $this->opcoes = $opcoes;

                return new Response(200);
            }]));
            $transporte->enviar($this->get(), $this->certificado);
            $this->assertSame($bundle, $this->opcoes['verify']);
        } finally {
            unlink($bundle);
        }
    }

    public function test_resposta_que_nao_e_json(): void
    {
        $resposta = $this->transporte([new Response(200, [], '<html>oi</html>')])->enviar($this->get(), $this->certificado);

        $this->assertNull($resposta->json());
        $this->assertTrue($resposta->sucesso());
    }
}
