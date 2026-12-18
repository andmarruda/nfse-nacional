<?php

declare(strict_types=1);

namespace Andmarruda\NfseNacional\Tests\Unidade;

use Andmarruda\NfseNacional\Dominio\Enums\TipoEmitente;
use Andmarruda\NfseNacional\Dominio\Erros\ErroDeValidacao;
use Andmarruda\NfseNacional\Dominio\Valores\Endereco;
use Andmarruda\NfseNacional\Tests\Apoio\DpsDeTeste;
use PHPUnit\Framework\TestCase;

final class ValidacaoLocalDaDpsTest extends TestCase
{
    public function test_base_nao_tem_problemas(): void
    {
        $this->assertSame([], DpsDeTeste::base()->problemas());
    }

    public function test_prestador_emitente_nao_informa_nome_endereco_nem_nif(): void
    {
        $dps = DpsDeTeste::base()->prestador(
            cnpj: DpsDeTeste::CNPJ_PRESTADOR,
            nome: 'Prestador SA',
            endereco: Endereco::nacional('Rua A', '1', 'Centro', '3550308', '01001000'),
        );

        $texto = implode("\n", $dps->problemas());
        $this->assertStringContainsString('E0121', $texto);
        $this->assertStringContainsString('E0128', $texto);

        $comNif = DpsDeTeste::base()->campo('prest.NIF', 'ABC');
        $this->assertStringContainsString('E0112', implode($comNif->problemas()));
    }

    public function test_tomador_emitente_pode_informar_dados_do_prestador(): void
    {
        $dps = DpsDeTeste::base()->emitidaPor(TipoEmitente::Tomador)->prestador(cnpj: DpsDeTeste::CNPJ_PRESTADOR, nome: 'Prestador SA');

        $this->assertSame([], $dps->problemas());
    }

    public function test_competencia_posterior_a_emissao(): void
    {
        $dps = DpsDeTeste::base()->competencia('2026-12-11');

        $this->assertStringContainsString('E0015', implode($dps->problemas()));
        $this->assertSame([], DpsDeTeste::base()->competencia('2026-12-10')->problemas());
        $this->assertSame([], DpsDeTeste::base()->competencia('2026-11-30')->problemas());
    }

    public function test_exatamente_uma_opcao_de_total_de_tributos(): void
    {
        $nenhuma = DpsDeTeste::base()->semCampo('valores.trib.totTrib');
        $this->assertStringContainsString('Informe uma opção', implode($nenhuma->problemas()));

        $duas = DpsDeTeste::base()->campo('valores.trib.totTrib.pTotTribSN', '1.00');
        $this->assertStringContainsString('só uma opção', implode($duas->problemas()));
    }

    public function test_valores_nao_negativos(): void
    {
        $dps = DpsDeTeste::base()->campo('valores.vServPrest.vServ', '-1.00')->campo('valores.trib.tribMun.pAliq', '-2.00');
        $texto = implode("\n", $dps->problemas());

        $this->assertStringContainsString('valores.vServPrest.vServ', $texto);
        $this->assertStringContainsString('valores.trib.tribMun.pAliq', $texto);
        $this->assertSame([], DpsDeTeste::base()->campo('valores.vAjusteBC.vAjusteBCIBSCBSComExt', '-5.00')->problemas());
    }

    public function test_aliquota_de_me_epp_sem_retencao(): void
    {
        $dps = DpsDeTeste::base()->aliquota('2.00');

        $this->assertStringContainsString('E0625', implode($dps->problemas()));
        $this->assertSame([], DpsDeTeste::base()->aliquota('2.00')->issRetido()->problemas());
        $this->assertSame([], DpsDeTeste::base()->naoOptanteDoSimples()->aliquota('2.00')->problemas());
    }

    public function test_validar_localmente_lanca_com_todos_os_problemas(): void
    {
        $dps = DpsDeTeste::base()->competencia('2026-12-11')->campo('prest.xNome', 'X');

        try {
            $dps->validarLocalmente();
            $this->fail('Deveria lançar');
        } catch (ErroDeValidacao $e) {
            $this->assertStringContainsString('E0015', $e->getMessage());
            $this->assertStringContainsString('E0121', $e->getMessage());
        }
    }
}
