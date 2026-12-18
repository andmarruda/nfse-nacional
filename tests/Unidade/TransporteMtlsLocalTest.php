<?php

declare(strict_types=1);

namespace Andmarruda\NfseNacional\Tests\Unidade;

use Andmarruda\NfseNacional\Dominio\Certificado\Certificado;
use Andmarruda\NfseNacional\Dominio\Enums\MetodoHttp;
use Andmarruda\NfseNacional\Dominio\Erros\FalhaDeTransporte;
use Andmarruda\NfseNacional\Dominio\Transporte\Requisicao;
use Andmarruda\NfseNacional\Infra\Http\TransporteGuzzle;
use Andmarruda\NfseNacional\Tests\Apoio\CertificadoDeTeste;
use PHPUnit\Framework\TestCase;

/**
 * Handshake mTLS de verdade contra `openssl s_server` local. Pula se o binário não existir.
 */
final class TransporteMtlsLocalTest extends TestCase
{
    /** @var resource|null */
    private $processo = null;

    private string $pasta = '';

    private int $porta = 0;

    protected function setUp(): void
    {
        if (trim((string) shell_exec('command -v openssl')) === '') {
            $this->markTestSkipped('Binário openssl não encontrado.');
        }

        $this->pasta = sys_get_temp_dir() . '/nfse-mtls-' . bin2hex(random_bytes(4));
        mkdir($this->pasta, 0700);
    }

    protected function tearDown(): void
    {
        if (is_resource($this->processo)) {
            proc_terminate($this->processo);
            proc_close($this->processo);
        }

        foreach (glob($this->pasta . '/*') ?: [] as $arquivo) {
            @unlink($arquivo);
        }
        if ($this->pasta !== '' && is_dir($this->pasta)) {
            @rmdir($this->pasta);
        }
    }

    private function iniciarServidor(string $certificadoDoCliente): void
    {
        $chave = $this->pasta . '/servidor.key';
        $certificado = $this->pasta . '/servidor.crt';
        $cliente = $this->pasta . '/cliente.crt';
        file_put_contents($cliente, $certificadoDoCliente);

        $comando = sprintf(
            'openssl req -x509 -newkey rsa:2048 -nodes -keyout %s -out %s -subj /CN=localhost -addext subjectAltName=DNS:localhost -days 2 2>&1',
            escapeshellarg($chave),
            escapeshellarg($certificado),
        );
        exec($comando, $saida, $codigo);
        $this->assertSame(0, $codigo, implode("\n", $saida));

        $socket = stream_socket_server('tcp://127.0.0.1:0');
        $this->assertNotFalse($socket);
        $this->porta = (int) substr((string) strrchr((string) stream_socket_get_name($socket, false), ':'), 1);
        fclose($socket);

        $processo = proc_open(
            ['openssl', 's_server', '-accept', (string) $this->porta, '-cert', $certificado, '-key', $chave, '-CAfile', $cliente, '-Verify', '1', '-verify_return_error', '-www', '-tls1_2'],
            [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']],
            $pipes,
        );
        $this->assertIsResource($processo);
        $this->processo = $processo;

        stream_set_blocking($pipes[1], false);
        $lido = '';
        for ($i = 0; $i < 100 && ! str_contains($lido, 'ACCEPT'); $i++) {
            $lido .= (string) fread($pipes[1], 4096);
            usleep(100_000);
        }

        if (str_contains($lido, 'ACCEPT')) {
            return;
        }

        $this->fail('openssl s_server não subiu.');
    }

    public function test_handshake_mtls_com_certificado_do_emitente(): void
    {
        $teste = CertificadoDeTeste::gerar();
        $this->iniciarServidor($teste->certificadoPem);
        $certificado = Certificado::dePfx($teste->pfx, $teste->senha);
        $transporte = new TransporteGuzzle(timeout: 10, timeoutDeConexao: 5, caBundle: $this->pasta . '/servidor.crt');

        $resposta = $transporte->enviar(new Requisicao(MetodoHttp::Get, "https://localhost:{$this->porta}/"), $certificado);

        $this->assertSame(200, $resposta->status);
        $this->assertStringContainsString('TLSv1.2', $resposta->corpo);
    }

    public function test_servidor_rejeita_certificado_que_nao_e_o_esperado(): void
    {
        $esperado = CertificadoDeTeste::gerar();
        $outro = CertificadoDeTeste::gerar();
        $this->iniciarServidor($esperado->certificadoPem);
        $certificado = Certificado::dePfx($outro->pfx, $outro->senha);
        $transporte = new TransporteGuzzle(timeout: 10, timeoutDeConexao: 5, caBundle: $this->pasta . '/servidor.crt');

        $this->expectException(FalhaDeTransporte::class);
        $transporte->enviar(new Requisicao(MetodoHttp::Get, "https://localhost:{$this->porta}/"), $certificado);
    }

    public function test_cliente_nao_confia_em_servidor_fora_do_bundle(): void
    {
        $teste = CertificadoDeTeste::gerar();
        $this->iniciarServidor($teste->certificadoPem);
        $certificado = Certificado::dePfx($teste->pfx, $teste->senha);
        // Bundle com outro certificado: a verificação do servidor tem de falhar, nunca ser ignorada.
        $outro = $this->pasta . '/outro.crt';
        file_put_contents($outro, CertificadoDeTeste::gerar()->certificadoPem);
        $transporte = new TransporteGuzzle(timeout: 10, timeoutDeConexao: 5, caBundle: $outro);

        $this->expectException(FalhaDeTransporte::class);
        $transporte->enviar(new Requisicao(MetodoHttp::Get, "https://localhost:{$this->porta}/"), $certificado);
    }
}
