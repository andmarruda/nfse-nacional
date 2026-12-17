<?php

declare(strict_types=1);

namespace Andmarruda\NfseNacional\Tests\Aceitacao;

use Andmarruda\NfseNacional\Dominio\Erros\AcessoNegado;
use Andmarruda\NfseNacional\Dominio\Erros\Apontamento;
use Andmarruda\NfseNacional\Dominio\Erros\CampoDesconhecido;
use Andmarruda\NfseNacional\Dominio\Erros\CampoNaoSuportadoNoLeiaute;
use Andmarruda\NfseNacional\Dominio\Erros\CertificadoInvalido;
use Andmarruda\NfseNacional\Dominio\Erros\EndpointIndisponivel;
use Andmarruda\NfseNacional\Dominio\Erros\ErroDeConfiguracao;
use Andmarruda\NfseNacional\Dominio\Erros\ErroDeValidacao;
use Andmarruda\NfseNacional\Dominio\Erros\FalhaDeTransporte;
use Andmarruda\NfseNacional\Dominio\Erros\LimiteDeRequisicoes;
use Andmarruda\NfseNacional\Dominio\Erros\NadaFoiEnviado;
use Andmarruda\NfseNacional\Dominio\Erros\NaoEncontrado;
use Andmarruda\NfseNacional\Dominio\Erros\NfseException;
use Andmarruda\NfseNacional\Dominio\Erros\PodeRepetir;
use Andmarruda\NfseNacional\Dominio\Erros\RejeicaoFiscal;
use Andmarruda\NfseNacional\Dominio\Erros\RespostaInesperada;
use Andmarruda\NfseNacional\Dominio\Erros\XmlForaDoSchema;
use Closure;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class ErrosTest extends TestCase
{
    /**
     * @return array<string, array{Closure(): NfseException, bool}>
     */
    public static function simples(): array
    {
        return [
            'configuracao' => [fn() => new ErroDeConfiguracao('mensagem'), true],
            'endpoint' => [fn() => new EndpointIndisponivel('mensagem'), true],
            'validacao' => [fn() => new ErroDeValidacao('mensagem'), true],
            'campo desconhecido' => [fn() => new CampoDesconhecido('mensagem'), true],
            'campo nao suportado' => [fn() => new CampoNaoSuportadoNoLeiaute('mensagem'), true],
            'xml fora do schema' => [fn() => new XmlForaDoSchema('mensagem'), true],
            'certificado' => [fn() => new CertificadoInvalido('mensagem'), true],
            'acesso negado' => [fn() => new AcessoNegado('mensagem'), false],
            'nao encontrado' => [fn() => new NaoEncontrado('mensagem'), false],
            'resposta inesperada' => [fn() => new RespostaInesperada('mensagem'), false],
        ];
    }

    /**
     * @param  Closure(): NfseException  $fabrica
     */
    #[DataProvider('simples')]
    public function test_marca_nada_foi_enviado_apenas_para_erro_local(Closure $fabrica, bool $local): void
    {
        $erro = $fabrica();

        $this->assertSame($local, $erro instanceof NadaFoiEnviado);
        $this->assertSame('mensagem', $erro->getMessage());
    }

    public function test_hierarquia_da_spec_12(): void
    {
        $this->assertInstanceOf(ErroDeConfiguracao::class, new EndpointIndisponivel());
        $this->assertInstanceOf(ErroDeValidacao::class, new CampoDesconhecido());
        $this->assertInstanceOf(ErroDeValidacao::class, new CampoNaoSuportadoNoLeiaute());
        $this->assertInstanceOf(ErroDeValidacao::class, new XmlForaDoSchema());
    }

    public function test_correlacao_propria_ou_recebida(): void
    {
        $a = new NaoEncontrado('x');
        $b = new NaoEncontrado('x', [], 'abc123');

        $this->assertSame(16, strlen($a->correlacao()));
        $this->assertNotSame($a->correlacao(), (new NaoEncontrado('x'))->correlacao());
        $this->assertSame(['correlacao' => 'abc123'], $b->contexto());
    }

    public function test_contexto_inclui_a_correlacao(): void
    {
        $erro = new AcessoNegado('x', ['status' => 403, 'operacao' => 'SefinConsultarNfse'], 'c1');

        $this->assertSame(['correlacao' => 'c1', 'status' => 403, 'operacao' => 'SefinConsultarNfse'], $erro->contexto());
    }

    public function test_limite_de_requisicoes_e_repetivel(): void
    {
        $erro = new LimiteDeRequisicoes('429', 30);

        $this->assertInstanceOf(PodeRepetir::class, $erro);
        $this->assertTrue($erro->seguroRepetir());
        $this->assertSame(30, $erro->retryAfter);
    }

    public function test_falha_de_transporte_informa_se_e_seguro_repetir(): void
    {
        $seguro = new FalhaDeTransporte('rede', true, 503);
        $inseguro = new FalhaDeTransporte('timeout no POST', false);

        $this->assertTrue($seguro->seguroRepetir());
        $this->assertSame(503, $seguro->status);
        $this->assertFalse($inseguro->seguroRepetir());
        $this->assertNull($inseguro->status);
    }

    public function test_rejeicao_fiscal_expoe_os_apontamentos(): void
    {
        $erro = new RejeicaoFiscal([
            new Apontamento('E0625', 'Valor inválido', 'vServ'),
            new Apontamento('E0100', 'Tomador ausente'),
            new Apontamento('E0200', 'Município não conveniado', ''),
        ], 'DPS123');

        $this->assertCount(3, $erro->apontamentos());
        $this->assertSame(['E0625', 'E0100', 'E0200'], $erro->codigos());
        $this->assertTrue($erro->tem('E0100'));
        $this->assertFalse($erro->tem('E9999'));
        $this->assertSame('DPS123', $erro->idDps);
        $this->assertSame(
            'E0625: Valor inválido (vServ); E0100: Tomador ausente; E0200: Município não conveniado',
            $erro->getMessage(),
        );
    }

    public function test_rejeicao_sem_apontamentos_usa_mensagem_generica(): void
    {
        $this->assertSame('Documento rejeitado pelo fisco.', (new RejeicaoFiscal([]))->getMessage());
    }
}
