<?php

declare(strict_types=1);

namespace Andmarruda\NfseNacional\Tests\Aceitacao;

use Andmarruda\NfseNacional\Aplicacao\ResolvedorDeEndpoint;
use Andmarruda\NfseNacional\Dominio\Enums\Ambiente;
use Andmarruda\NfseNacional\Dominio\Enums\Papel;
use Andmarruda\NfseNacional\Dominio\Erros\EndpointIndisponivel;
use Andmarruda\NfseNacional\Dominio\Erros\ErroDeConfiguracao;
use Andmarruda\NfseNacional\Dominio\Erros\ErroDeValidacao;
use Andmarruda\NfseNacional\Dominio\Operacoes\CatalogoDeOperacoes;
use Andmarruda\NfseNacional\Dominio\Operacoes\Operacao;
use PHPUnit\Framework\TestCase;

final class EndpointsTest extends TestCase
{
    /**
     * @param  array<array-key, mixed>  $sobrepor
     * @return array<array-key, mixed>
     */
    private function configuracao(array $sobrepor = []): array
    {
        $configuracao = require __DIR__ . '/../../config/nfse.php';
        $this->assertIsArray($configuracao);

        return array_replace_recursive($configuracao, $sobrepor);
    }

    public function test_monta_a_url_com_base_e_path(): void
    {
        $r = new ResolvedorDeEndpoint($this->configuracao());

        $this->assertSame(
            'https://sefin.nfse.gov.br/SefinNacional/nfse',
            $r->url(Operacao::SefinEmitir, Ambiente::Producao, 'v1'),
        );
        $this->assertSame(
            'https://sefin.producaorestrita.nfse.gov.br/SefinNacional/nfse/ABC123/eventos/101101/1',
            $r->url(Operacao::SefinConsultarEvento, Ambiente::ProducaoRestrita, 'v1', [
                'chaveAcesso' => 'ABC123', 'tipoEvento' => '101101', 'numSeqEvento' => 1,
            ]),
        );
    }

    public function test_trocar_a_base_na_configuracao_muda_a_url(): void
    {
        $r = new ResolvedorDeEndpoint($this->configuracao([
            'sistemas' => ['sefin' => ['v1' => ['producao' => 'https://emissor.exemplo.gov.br/api']]],
        ]));

        $this->assertSame(
            'https://emissor.exemplo.gov.br/api/nfse',
            $r->url(Operacao::SefinEmitir, Ambiente::Producao, 'v1'),
        );
    }

    public function test_sobreposicao_por_municipio_vence_a_base_nacional(): void
    {
        $r = new ResolvedorDeEndpoint($this->configuracao([
            'sobreposicoes' => ['municipios' => ['3511102' => ['sefin' => ['v1' => ['producao' => 'https://municipio.exemplo/sefin/']]]]],
        ]));

        $this->assertSame(
            'https://municipio.exemplo/sefin/nfse',
            $r->url(Operacao::SefinEmitir, Ambiente::Producao, 'v1', [], null, '3511102'),
        );
        $this->assertSame(
            'https://sefin.nfse.gov.br/SefinNacional/nfse',
            $r->url(Operacao::SefinEmitir, Ambiente::Producao, 'v1', [], null, '3550308'),
        );
    }

    public function test_sobreposicao_por_emitente_vence_a_de_municipio(): void
    {
        $r = new ResolvedorDeEndpoint($this->configuracao([
            'sobreposicoes' => [
                'municipios' => ['3511102' => ['sefin' => ['v1' => ['producao' => 'https://municipio.exemplo']]]],
                'emitentes' => ['filial' => ['sefin' => ['v1' => ['producao' => 'https://filial.exemplo']]]],
            ],
        ]));

        $this->assertSame(
            'https://filial.exemplo/nfse',
            $r->url(Operacao::SefinEmitir, Ambiente::Producao, 'v1', [], 'filial', '3511102'),
        );
    }

    public function test_base_nula_lanca_endpoint_indisponivel_com_a_chave_a_preencher(): void
    {
        $r = new ResolvedorDeEndpoint($this->configuracao());

        try {
            $r->url(Operacao::SefinEmitir, Ambiente::ProducaoRestrita, 'v2');
            $this->fail('Deveria lançar EndpointIndisponivel.');
        } catch (EndpointIndisponivel $e) {
            $this->assertStringContainsString('nfse.sistemas.sefin.v2.producao_restrita', $e->getMessage());
            $this->assertSame('sefin.emitir', $e->contexto()['operacao']);
        }
    }

    public function test_sistema_sem_v2_usa_a_v1(): void
    {
        $r = new ResolvedorDeEndpoint($this->configuracao());

        $this->assertSame(
            'https://adn.nfse.gov.br/contribuintes/DFe/0',
            $r->url(Operacao::AdnDistribuirDfe, Ambiente::Producao, 'v2', ['NSU' => 0]),
        );
    }

    public function test_parametros_de_path_sao_codificados(): void
    {
        $r = new ResolvedorDeEndpoint($this->configuracao());

        $url = $r->url(Operacao::SefinConsultarDps, Ambiente::Producao, 'v1', ['id' => 'a/b c']);

        $this->assertSame('https://sefin.nfse.gov.br/SefinNacional/dps/a%2Fb%20c', $url);
    }

    public function test_parametro_faltando_e_erro_de_validacao(): void
    {
        $r = new ResolvedorDeEndpoint($this->configuracao());

        $this->expectException(ErroDeValidacao::class);
        $this->expectExceptionMessage('chaveAcesso');
        $r->url(Operacao::SefinConsultarNfse, Ambiente::Producao, 'v1');
    }

    public function test_ambiente_aceita_homologacao_como_sinonimo(): void
    {
        $this->assertSame(Ambiente::ProducaoRestrita, Ambiente::deTexto('homologacao'));
        $this->assertSame(Ambiente::Producao, Ambiente::deTexto(' Producao '));
        $this->assertSame(2, Ambiente::ProducaoRestrita->tpAmb());
        $this->assertSame('HOMOLOGACAO', Ambiente::ProducaoRestrita->nomeAdn());
        $this->assertSame('PRODUCAO', Ambiente::Producao->nomeAdn());

        $this->expectException(ErroDeConfiguracao::class);
        Ambiente::deTexto('teste');
    }

    public function test_so_post_nao_e_seguro_repetir(): void
    {
        $this->assertFalse(Operacao::SefinEmitir->seguroRepetir());
        $this->assertFalse(Operacao::SefinRegistrarEvento->seguroRepetir());
        $this->assertTrue(Operacao::SefinConsultarNfse->seguroRepetir());
        $this->assertTrue(Operacao::SefinVerificarDps->seguroRepetir());
    }

    public function test_catalogo_cobre_o_inventario_r01_a_r54(): void
    {
        $recursos = [];
        foreach (CatalogoDeOperacoes::todas() as $o) {
            if ($o->recurso() !== null) {
                $recursos[$o->recurso()] = true;
            }
        }

        // R-10 (substituição) é a DPS com `subst` enviada em R-01; R-41 é geração local; R-52 tem o mesmo
        // método e path de R-51 (GET /DFe/{NSU}). Não são rotas distintas.
        $esperados = array_merge(range(1, 9), [20, 21], range(30, 38), [40], range(50, 51), [53, 54]);
        $faltando = [];
        foreach ($esperados as $n) {
            if (! isset($recursos[sprintf('R-%02d', $n)])) {
                $faltando[] = sprintf('R-%02d', $n);
            }
        }

        $this->assertSame([], $faltando);
    }

    public function test_operacoes_de_municipio_ficam_marcadas(): void
    {
        $this->assertSame(Papel::Municipio, Operacao::CncReceber->papel());
        $this->assertSame(Papel::Contribuinte, Operacao::SefinEmitir->papel());
    }
}
