<?php

declare(strict_types=1);

namespace Andmarruda\NfseNacional\Tests\Unidade;

use Andmarruda\NfseNacional\Aplicacao\ResolvedorDeEndpoint;
use Andmarruda\NfseNacional\Dominio\Certificado\Certificado;
use Andmarruda\NfseNacional\Dominio\Emitentes\Emitente;
use Andmarruda\NfseNacional\Dominio\Enums\Ambiente;
use Andmarruda\NfseNacional\Dominio\Enums\MetodoHttp;
use Andmarruda\NfseNacional\Dominio\Enums\Papel;
use Andmarruda\NfseNacional\Dominio\Enums\Sistema;
use Andmarruda\NfseNacional\Dominio\Enums\SituacaoDaOperacao;
use Andmarruda\NfseNacional\Dominio\Erros\AcessoNegado;
use Andmarruda\NfseNacional\Dominio\Erros\ErroDeValidacao;
use Andmarruda\NfseNacional\Dominio\Erros\FalhaDeTransporte;
use Andmarruda\NfseNacional\Dominio\Erros\LimiteDeRequisicoes;
use Andmarruda\NfseNacional\Dominio\Erros\NaoEncontrado;
use Andmarruda\NfseNacional\Dominio\Erros\RejeicaoFiscal;
use Andmarruda\NfseNacional\Dominio\Erros\RequisicaoInvalida;
use Andmarruda\NfseNacional\Dominio\Erros\RespostaInesperada;
use Andmarruda\NfseNacional\Dominio\Operacoes\Operacao;
use Andmarruda\NfseNacional\Dominio\Transporte\ContextoDeChamada;
use Andmarruda\NfseNacional\Dominio\Transporte\Resposta;
use Andmarruda\NfseNacional\Dominio\Valores\ChaveAcesso;
use Andmarruda\NfseNacional\Dominio\Valores\IdDps;
use Andmarruda\NfseNacional\Infra\Sefin\ClienteSefin;
use Andmarruda\NfseNacional\Infra\Xml\Codec;
use Andmarruda\NfseNacional\Tests\Apoio\CertificadoDeTeste;
use Andmarruda\NfseNacional\Tests\Apoio\FixturesDeSefin;
use Andmarruda\NfseNacional\Tests\Apoio\TransporteFalso;
use PHPUnit\Framework\TestCase;
use Throwable;

final class ClienteSefinTest extends TestCase
{
    private const ID_DPS = 'DPS355030821122233300018100900000000000000001';

    private const BASE = 'https://sefin.teste/SefinNacional';

    private ContextoDeChamada $contexto;

    protected function setUp(): void
    {
        $teste = CertificadoDeTeste::gerar();
        $emitente = new Emitente('principal', Certificado::dePfx($teste->pfx, $teste->senha));
        $this->contexto = new ContextoDeChamada($emitente, Ambiente::ProducaoRestrita);
    }

    private function cliente(TransporteFalso $transporte): ClienteSefin
    {
        $config = ['sistemas' => ['sefin' => ['v1' => ['producao_restrita' => self::BASE, 'producao' => self::BASE]]]];

        return new ClienteSefin($transporte, new ResolvedorDeEndpoint($config));
    }

    /**
     * @return array<string, string>
     */
    private function corpoEnviado(string $json): array
    {
        $dados = json_decode($json, true, flags: JSON_THROW_ON_ERROR);
        $this->assertIsArray($dados);

        $saida = [];
        foreach ($dados as $campo => $valor) {
            $this->assertIsString($valor);
            $saida[(string) $campo] = $valor;
        }

        return $saida;
    }

    private function chave(): ChaveAcesso
    {
        $this->assertSame(1, preg_match('/<infNFSe[^>]*\bId="NFS([0-9A-Z]{50})"/', FixturesDeSefin::xmlDaNfse(), $m));

        return ChaveAcesso::de((string) ($m[1] ?? ''));
    }

    // --- R-01 emitir -------------------------------------------------------------------------

    public function test_emitir_201_devolve_a_nota_e_os_alertas(): void
    {
        $transporte = new TransporteFalso([FixturesDeSefin::resposta('emitir-201', 201)]);

        $resposta = $this->cliente($transporte)->emitir($this->contexto, '<DPS>assinada</DPS>');

        $this->assertSame(self::ID_DPS, $resposta->idDps->valor());
        $this->assertSame($this->chave()->valor(), $resposta->chave->valor());
        $this->assertSame(FixturesDeSefin::xmlDaNfse(), $resposta->xmlNfse);
        $this->assertSame(Ambiente::ProducaoRestrita, $resposta->ambiente);
        $this->assertSame('SefinNacional_1.6.0', $resposta->versaoDoAplicativo);
        $this->assertSame('2026-12-01', $resposta->processadoEm->format('Y-m-d'));
        $this->assertCount(1, $resposta->alertas);
        $this->assertSame('A0001', $resposta->alertas[0]->codigo);
        $this->assertSame('complemento do alerta', $resposta->alertas[0]->complemento);
    }

    public function test_emitir_monta_o_post_com_a_dps_em_gzip_base64(): void
    {
        $transporte = new TransporteFalso([FixturesDeSefin::resposta('emitir-201', 201)]);

        $this->cliente($transporte)->emitir($this->contexto, '<DPS>assinada</DPS>');

        $enviada = $transporte->recebidas[0];
        $this->assertSame(MetodoHttp::Post, $enviada->metodo);
        $this->assertSame(self::BASE . '/nfse', $enviada->url);
        $this->assertSame(Operacao::SefinEmitir, $enviada->operacao);
        $this->assertSame('application/json', $enviada->cabecalhos['Content-Type']);
        $this->assertNotSame('', $enviada->correlacao);
        $corpo = $this->corpoEnviado((string) $enviada->corpo);
        $this->assertSame(['dpsXmlGZipB64'], array_keys($corpo));
        $this->assertSame('<DPS>assinada</DPS>', (new Codec())->descompactar($corpo['dpsXmlGZipB64']));
        $this->assertFalse($enviada->seguroRepetir());
    }

    public function test_emitir_400_rejeicao_com_todos_os_apontamentos(): void
    {
        $transporte = new TransporteFalso([FixturesDeSefin::resposta('emitir-400', 400)]);

        try {
            $this->cliente($transporte)->emitir($this->contexto, '<DPS/>');
            $this->fail('Esperava RejeicaoFiscal.');
        } catch (RejeicaoFiscal $e) {
            $this->assertSame(['E0625', 'E0015', 'E0008'], $e->codigos());
            $this->assertSame(self::ID_DPS, $e->idDps);
            $this->assertSame('infDPS/valores/trib/tribMun/pAliq', $e->apontamentos()[0]->complemento);
            $this->assertNull($e->apontamentos()[2]->complemento);
        }
    }

    public function test_emitir_400_com_erro_unico_no_formato_erro_tambem_vira_rejeicao(): void
    {
        $corpo = '{"erro":{"codigo":"E0010","descricao":"Chave inválida"}}';
        $transporte = new TransporteFalso([new Resposta(400, [], $corpo)]);

        try {
            $this->cliente($transporte)->emitir($this->contexto, '<DPS/>');
            $this->fail('Esperava RejeicaoFiscal.');
        } catch (RejeicaoFiscal $e) {
            $this->assertSame(['E0010'], $e->codigos());
        }
    }

    public function test_emitir_403_acesso_negado(): void
    {
        $this->expectException(AcessoNegado::class);
        $this->expectExceptionMessage('E1200');
        $this->cliente(new TransporteFalso([FixturesDeSefin::resposta('emitir-403', 403)]))->emitir($this->contexto, '<DPS/>');
    }

    public function test_emitir_500_e_falha_de_transporte_que_nao_se_repete_sozinha(): void
    {
        try {
            $this->cliente(new TransporteFalso([FixturesDeSefin::resposta('emitir-500', 500)]))->emitir($this->contexto, '<DPS/>');
            $this->fail('Esperava FalhaDeTransporte.');
        } catch (FalhaDeTransporte $e) {
            $this->assertFalse($e->seguroRepetir());
            $this->assertSame(500, $e->status);
            $this->assertStringContainsString('E9999', $e->getMessage());
        }
    }

    public function test_emitir_429_limite_de_requisicoes_com_retry_after(): void
    {
        try {
            $this->cliente(new TransporteFalso([new Resposta(429, ['retry-after' => '7'], '<html>Too Many Requests</html>')]))->emitir($this->contexto, '<DPS/>');
            $this->fail('Esperava LimiteDeRequisicoes.');
        } catch (LimiteDeRequisicoes $e) {
            $this->assertSame(7, $e->retryAfter);
        }
    }

    public function test_emitir_com_corpo_de_sucesso_que_nao_e_json_e_resposta_inesperada(): void
    {
        $this->expectException(RespostaInesperada::class);
        $this->cliente(new TransporteFalso([new Resposta(201, [], '<html>proxy</html>')]))->emitir($this->contexto, '<DPS/>');
    }

    public function test_emitir_com_sucesso_sem_chave_ou_com_id_invalido_e_resposta_inesperada(): void
    {
        $semChave = (string) json_encode(['tipoAmbiente' => 2, 'idDps' => self::ID_DPS, 'nfseXmlGZipB64' => 'x']);
        try {
            $this->cliente(new TransporteFalso([new Resposta(201, [], $semChave)]))->emitir($this->contexto, '<DPS/>');
            $this->fail('Esperava RespostaInesperada.');
        } catch (RespostaInesperada $e) {
            $this->assertStringContainsString('chaveAcesso', $e->getMessage());
        }

        $idRuim = str_replace(self::ID_DPS, 'DPS123', FixturesDeSefin::corpo('emitir-201'));
        $this->expectException(RespostaInesperada::class);
        $this->cliente(new TransporteFalso([new Resposta(201, [], $idRuim)]))->emitir($this->contexto, '<DPS/>');
    }

    public function test_emitir_sem_xml_nao_envia_nada(): void
    {
        $transporte = new TransporteFalso([]);

        try {
            $this->cliente($transporte)->emitir($this->contexto, '  ');
            $this->fail('Esperava ErroDeValidacao.');
        } catch (ErroDeValidacao) {
            $this->assertSame(0, $transporte->chamadas);
        }
    }

    // --- R-09 emitir por decisão judicial ----------------------------------------------------

    public function test_decisao_judicial_201(): void
    {
        $transporte = new TransporteFalso([FixturesDeSefin::resposta('decisao-judicial-201', 201)]);

        $resposta = $this->cliente($transporte)->emitirPorDecisaoJudicial($this->contexto, '<NFSe>assinada</NFSe>');

        $this->assertSame($this->chave()->valor(), $resposta->chave->valor());
        $this->assertSame([], $resposta->alertas);
        $enviada = $transporte->recebidas[0];
        $this->assertSame(self::BASE . '/decisao-judicial/nfse', $enviada->url);
        $corpo = $this->corpoEnviado((string) $enviada->corpo);
        $this->assertSame(['xmlGZipB64'], array_keys($corpo));
        $this->assertSame('<NFSe>assinada</NFSe>', (new Codec())->descompactar($corpo['xmlGZipB64']));
    }

    public function test_decisao_judicial_400_403_500(): void
    {
        try {
            $this->cliente(new TransporteFalso([FixturesDeSefin::resposta('decisao-judicial-400', 400)]))->emitirPorDecisaoJudicial($this->contexto, '<NFSe/>');
            $this->fail('Esperava RejeicaoFiscal.');
        } catch (RejeicaoFiscal $e) {
            $this->assertSame(['E0900'], $e->codigos());
        }

        try {
            $this->cliente(new TransporteFalso([FixturesDeSefin::resposta('decisao-judicial-403', 403)]))->emitirPorDecisaoJudicial($this->contexto, '<NFSe/>');
            $this->fail('Esperava AcessoNegado.');
        } catch (AcessoNegado) {
            $this->addToAssertionCount(1);
        }

        $this->expectException(FalhaDeTransporte::class);
        $this->cliente(new TransporteFalso([FixturesDeSefin::resposta('decisao-judicial-500', 500)]))->emitirPorDecisaoJudicial($this->contexto, '<NFSe/>');
    }

    // --- R-02 consultar NFS-e ----------------------------------------------------------------

    public function test_consultar_nfse_200_devolve_o_xml_descompactado(): void
    {
        $transporte = new TransporteFalso([FixturesDeSefin::resposta('consultar-nfse-200', 200)]);

        $xml = $this->cliente($transporte)->consultarNfse($this->contexto, $this->chave());

        $this->assertSame(FixturesDeSefin::xmlDaNfse(), $xml);
        $this->assertSame(MetodoHttp::Get, $transporte->recebidas[0]->metodo);
        $this->assertSame(self::BASE . '/nfse/' . $this->chave()->valor(), $transporte->recebidas[0]->url);
        $this->assertTrue($transporte->recebidas[0]->seguroRepetir());
    }

    public function test_consultar_nfse_400_e_requisicao_invalida(): void
    {
        try {
            $this->cliente(new TransporteFalso([FixturesDeSefin::resposta('consultar-nfse-400', 400)]))->consultarNfse($this->contexto, $this->chave());
            $this->fail('Esperava RequisicaoInvalida.');
        } catch (RequisicaoInvalida $e) {
            $this->assertSame('E0010', $e->apontamentos()[0]->codigo);
        }
    }

    public function test_consultar_nfse_401_e_403_acesso_negado(): void
    {
        foreach ([401, 403] as $status) {
            try {
                $this->cliente(new TransporteFalso([FixturesDeSefin::resposta("consultar-nfse-{$status}", $status)]))->consultarNfse($this->contexto, $this->chave());
                $this->fail('Esperava AcessoNegado.');
            } catch (AcessoNegado $e) {
                $this->assertStringContainsString((string) $status, $e->getMessage());
            }
        }
    }

    public function test_consultar_nfse_404_nao_encontrado(): void
    {
        $this->expectException(NaoEncontrado::class);
        $this->cliente(new TransporteFalso([FixturesDeSefin::resposta('consultar-nfse-404', 404)]))->consultarNfse($this->contexto, $this->chave());
    }

    public function test_consultar_nfse_5xx_e_429(): void
    {
        try {
            $this->cliente(new TransporteFalso([new Resposta(503, [], 'indisponível')]))->consultarNfse($this->contexto, $this->chave());
            $this->fail('Esperava FalhaDeTransporte.');
        } catch (FalhaDeTransporte $e) {
            $this->assertTrue($e->seguroRepetir());
        }

        $this->expectException(LimiteDeRequisicoes::class);
        $this->cliente(new TransporteFalso([new Resposta(429)]))->consultarNfse($this->contexto, $this->chave());
    }

    // --- R-03 consultar DPS ------------------------------------------------------------------

    public function test_consultar_dps_200_gerada_com_chave(): void
    {
        $resultado = $this->cliente(new TransporteFalso([FixturesDeSefin::resposta('consultar-dps-200', 200)]))
            ->consultarDps($this->contexto, IdDps::de(self::ID_DPS));

        $this->assertTrue($resultado->gerada);
        $this->assertSame($this->chave()->valor(), $resultado->chave?->valor());
    }

    public function test_consultar_dps_200_sem_chave_continua_gerada_a34(): void
    {
        $resultado = $this->cliente(new TransporteFalso([FixturesDeSefin::resposta('consultar-dps-200-sem-chave', 200)]))
            ->consultarDps($this->contexto, IdDps::de(self::ID_DPS));

        $this->assertTrue($resultado->gerada);
        $this->assertNull($resultado->chave);
    }

    public function test_consultar_dps_404_nao_e_erro(): void
    {
        $transporte = new TransporteFalso([FixturesDeSefin::resposta('consultar-dps-404', 404)]);

        $resultado = $this->cliente($transporte)->consultarDps($this->contexto, IdDps::de(self::ID_DPS));

        $this->assertFalse($resultado->gerada);
        $this->assertNull($resultado->chave);
        $this->assertSame(self::BASE . '/dps/' . self::ID_DPS, $transporte->recebidas[0]->url);
    }

    public function test_consultar_dps_400_401_403(): void
    {
        try {
            $this->cliente(new TransporteFalso([FixturesDeSefin::resposta('consultar-dps-400', 400)]))->consultarDps($this->contexto, IdDps::de(self::ID_DPS));
            $this->fail('Esperava RequisicaoInvalida.');
        } catch (RequisicaoInvalida) {
            $this->addToAssertionCount(1);
        }

        $this->expectException(AcessoNegado::class);
        $this->cliente(new TransporteFalso([new Resposta(403)]))->consultarDps($this->contexto, IdDps::de(self::ID_DPS));
    }

    // --- R-04 existe DPS ---------------------------------------------------------------------

    public function test_existe_dps_200_404_e_400(): void
    {
        $id = IdDps::de(self::ID_DPS);

        $transporte = new TransporteFalso([new Resposta(200), new Resposta(404), new Resposta(400)]);
        $cliente = $this->cliente($transporte);

        $this->assertTrue($cliente->existeDps($this->contexto, $id));
        $this->assertFalse($cliente->existeDps($this->contexto, $id));
        $this->assertSame(MetodoHttp::Head, $transporte->recebidas[0]->metodo);

        $this->expectException(RequisicaoInvalida::class);
        $this->expectExceptionMessage('400');
        $cliente->existeDps($this->contexto, $id);
    }

    public function test_existe_dps_403_e_5xx(): void
    {
        $id = IdDps::de(self::ID_DPS);

        try {
            $this->cliente(new TransporteFalso([new Resposta(403)]))->existeDps($this->contexto, $id);
            $this->fail('Esperava AcessoNegado.');
        } catch (AcessoNegado) {
            $this->addToAssertionCount(1);
        }

        $this->expectException(FalhaDeTransporte::class);
        $this->cliente(new TransporteFalso([new Resposta(502)]))->existeDps($this->contexto, $id);
    }

    // --- corpo de erro que não é JSON --------------------------------------------------------

    public function test_corpo_html_gigante_em_4xx_e_5xx_vira_excecao_com_trecho_curto(): void
    {
        $html = '<html><body>' . str_repeat('erro do gateway ', 2000) . '</body></html>';
        $casos = [
            [400, 'consultar'], [401, 'consultar'], [404, 'emitir'], [418, 'emitir'], [500, 'emitir'], [502, 'consultar'],
        ];

        foreach ($casos as [$status, $operacao]) {
            $cliente = $this->cliente(new TransporteFalso([new Resposta($status, [], $html)]));
            try {
                $operacao === 'emitir'
                    ? $cliente->emitir($this->contexto, '<DPS/>')
                    : $cliente->consultarNfse($this->contexto, $this->chave());
                $this->fail("Esperava exceção para {$status}.");
            } catch (Throwable $e) {
                $this->assertLessThan(900, strlen($e->getMessage()), "status {$status}");
                $this->assertStringContainsString('erro do gateway', $e->getMessage());
            }
        }
    }

    public function test_400_na_emissao_sem_apontamentos_legiveis_e_resposta_inesperada(): void
    {
        $this->expectException(RespostaInesperada::class);
        $this->expectExceptionMessage('sem apontamentos');
        $this->cliente(new TransporteFalso([new Resposta(400, [], '<html>Bad Request</html>')]))->emitir($this->contexto, '<DPS/>');
    }

    // --- FF-01: operação ativa ↔ método ------------------------------------------------------

    public function test_toda_operacao_ativa_do_contribuinte_da_sefin_tem_metodo_no_cliente(): void
    {
        $esperadas = ['R-01', 'R-02', 'R-03', 'R-04', 'R-09'];
        $encontradas = [];

        foreach (Operacao::cases() as $operacao) {
            if ($operacao->sistema() !== Sistema::Sefin || $operacao->papel() !== Papel::Contribuinte || $operacao->situacao() !== SituacaoDaOperacao::Ativa) {
                continue;
            }
            if (! in_array($operacao->recurso(), $esperadas, true)) {
                continue; // eventos (R-05, R-06) chegam na T-042
            }
            $encontradas[] = $operacao->recurso();
            $mapa = ClienteSefin::OPERACOES;
            $this->assertArrayHasKey($operacao->value, $mapa, "{$operacao->value} sem método no ClienteSefin::OPERACOES");
            $this->assertTrue(method_exists(ClienteSefin::class, (string) ($mapa[$operacao->value] ?? '')));
        }

        $this->assertEqualsCanonicalizing($esperadas, $encontradas);
        foreach (array_keys(ClienteSefin::OPERACOES) as $valor) {
            $this->assertInstanceOf(Operacao::class, Operacao::tryFrom($valor), "{$valor} não está no catálogo");
        }
    }
}
