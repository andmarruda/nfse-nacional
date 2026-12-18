<?php

declare(strict_types=1);

namespace Andmarruda\NfseNacional\Tests\Fitness;

use Andmarruda\NfseNacional\Dominio\Contratos\Leiaute;
use Andmarruda\NfseNacional\Dominio\Erros\CampoNaoSuportadoNoLeiaute;
use Andmarruda\NfseNacional\Dominio\Erros\XmlForaDoSchema;
use Andmarruda\NfseNacional\Infra\Leiaute\LeiauteV101;
use Andmarruda\NfseNacional\Infra\Leiaute\LeiauteV102;
use Andmarruda\NfseNacional\Infra\Leiaute\ValidadorXsd;
use Andmarruda\NfseNacional\Tests\Apoio\FixturesDeDps;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * FF-03: o conjunto de fixtures de DPS valida no leiaute 1.02 (forma canônica). No 1.01 cada
 * fixture tem um desfecho declarado: gera XML válido, é recusada com `CampoNaoSuportadoNoLeiaute`
 * (o 1.01 não tem onde pôr o campo) ou o valor cai fora do domínio do XSD 1.01 (`XmlForaDoSchema`).
 * Nunca pode sair XML sem lugar certo para um campo.
 */
final class FixturesDeDpsTest extends TestCase
{
    private const VALIDA = 'valida';

    private const SEM_LUGAR = 'sem-lugar';

    private const FORA_DO_DOMINIO = 'fora-do-dominio';

    /** @var array<string, string> */
    private const DESFECHO_NO_1_01 = [
        '01-simples-me-epp-tomador-pj' => self::VALIDA,
        '02-mei' => self::VALIDA,
        '03-nao-optante-iss-aliquota' => self::VALIDA,
        '04-iss-retido-pelo-tomador' => self::VALIDA,
        '05-tomador-pessoa-fisica' => self::VALIDA,
        '06-tomador-no-exterior-exportacao' => self::SEM_LUGAR, // comExt.nFatura/vFatura são do 1.02
        '07-sem-tomador' => self::VALIDA,
        '08-com-intermediario' => self::VALIDA,
        '09-construcao-civil-obra' => self::VALIDA,
        '10-descontos-e-ajuste-de-base' => self::SEM_LUGAR, // vAjusteBC (NT 009 item 2.3)
        '11-ibs-cbs-completo' => self::VALIDA,
        '12-locacao-de-imovel' => self::SEM_LUGAR, // imovel reestruturado (NT 009 item 2.6)
        '13-substituicao' => self::VALIDA,
        '14-cnpj-alfanumerico' => self::FORA_DO_DOMINIO, // CNPJ alfanumérico só no 1.02 (NT 009 item 2.1)
    ];

    /**
     * @return iterable<string, array{string}>
     */
    public static function fixtures(): iterable
    {
        foreach (FixturesDeDps::nomes() as $nome) {
            yield $nome => [$nome];
        }
    }

    public function test_ha_as_14_fixtures_da_spec(): void
    {
        $this->assertCount(14, FixturesDeDps::nomes());
    }

    #[DataProvider('fixtures')]
    public function test_valida_no_leiaute_1_02(string $nome): void
    {
        $dps = FixturesDeDps::obter($nome);
        $dps->validarLocalmente();

        $this->serializarEValidar($dps->paraArvore('1.02'), LeiauteV102::padrao());
        $this->addToAssertionCount(1);
    }

    public function test_todas_as_fixtures_tem_desfecho_declarado_no_1_01(): void
    {
        $this->assertEqualsCanonicalizing(FixturesDeDps::nomes(), array_keys(self::DESFECHO_NO_1_01));
    }

    #[DataProvider('fixtures')]
    public function test_no_leiaute_1_01_tem_o_desfecho_declarado(string $nome): void
    {
        $leiaute = LeiauteV101::padrao();
        $arvore = FixturesDeDps::obter($nome)->paraArvore('1.01');

        switch (self::DESFECHO_NO_1_01[$nome]) {
            case self::VALIDA:
                $this->serializarEValidar($arvore, $leiaute);
                $this->addToAssertionCount(1);
                break;
            case self::SEM_LUGAR:
                $this->expectException(CampoNaoSuportadoNoLeiaute::class);
                $leiaute->serializar('DPS', $arvore);
                break;
            default:
                $this->expectException(XmlForaDoSchema::class);
                $this->serializarEValidar($arvore, $leiaute);
        }
    }

    public function test_a_mesma_dps_simples_gera_xml_valido_nos_dois_leiautes(): void
    {
        $dps = FixturesDeDps::obter('01-simples-me-epp-tomador-pj');

        $this->serializarEValidar($dps->paraArvore('1.02'), LeiauteV102::padrao());
        $this->serializarEValidar($dps->paraArvore('1.01'), LeiauteV101::padrao());
        $this->addToAssertionCount(2);
    }

    public function test_no_1_01_finNFSe_indDest_e_cst_vao_para_dentro_do_ibscbs_e_voltam_na_leitura(): void
    {
        $leiaute = LeiauteV101::padrao();
        $arvore = FixturesDeDps::obter('11-ibs-cbs-completo')->paraArvore('1.01');

        $xml = $leiaute->serializar('DPS', $arvore);
        $lida = $leiaute->ler($xml);

        $this->assertStringContainsString('<IBSCBS><finNFSe>0</finNFSe>', $xml);
        $this->assertStringContainsString('<indDest>0</indDest><valores>', $xml);
        $this->assertStringContainsString('<gIBSCBS><CST>', $xml);
        $this->assertEquals($arvore->todos(), $lida->todos());
    }

    public function test_no_1_01_sem_ibscbs_os_padroes_sao_omitidos_e_o_resto_e_recusado(): void
    {
        $leiaute = LeiauteV101::padrao();
        $simples = FixturesDeDps::obter('01-simples-me-epp-tomador-pj')->paraArvore('1.01');

        $xml = $leiaute->serializar('DPS', $simples);
        $this->assertStringNotContainsString('finNFSe', $xml);
        $this->assertStringNotContainsString('indDest', $xml);

        $this->expectException(CampoNaoSuportadoNoLeiaute::class);
        $this->expectExceptionMessage('indDest');
        $leiaute->serializar('DPS', $simples->com('infDPS.indDest', '1'));
    }

    public function test_no_1_01_dest_sem_ibscbs_e_recusado(): void
    {
        $simples = FixturesDeDps::obter('01-simples-me-epp-tomador-pj')->paraArvore('1.01');

        $this->expectException(CampoNaoSuportadoNoLeiaute::class);
        $this->expectExceptionMessage('destinatário');
        LeiauteV101::padrao()->serializar('DPS', $simples->com('infDPS.dest.CNPJ', '11222333000181'));
    }

    #[DataProvider('fixtures')]
    public function test_ida_e_volta_pela_leitura(string $nome): void
    {
        $leiaute = LeiauteV102::padrao();
        $arvore = FixturesDeDps::obter($nome)->paraArvore('1.02');

        $lida = $leiaute->ler($leiaute->serializar('DPS', $arvore));

        $this->assertEquals($arvore->todos(), $lida->todos());
    }

    private function serializarEValidar(\Andmarruda\NfseNacional\Dominio\Leiaute\ArvoreDeCampos $arvore, Leiaute $leiaute): void
    {
        (new ValidadorXsd())->validar($leiaute->serializar('DPS', $arvore), $leiaute, 'DPS');
    }
}
