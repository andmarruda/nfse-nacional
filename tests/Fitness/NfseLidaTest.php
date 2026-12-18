<?php

declare(strict_types=1);

namespace Andmarruda\NfseNacional\Tests\Fitness;

use Andmarruda\NfseNacional\Dominio\Enums\FormacaoDaChave;
use Andmarruda\NfseNacional\Dominio\Erros\ErroDeConfiguracao;
use Andmarruda\NfseNacional\Dominio\Erros\RespostaInesperada;
use Andmarruda\NfseNacional\Infra\Leiaute\DetectorDeLeiaute;
use Andmarruda\NfseNacional\Infra\Leiaute\LeiauteV101;
use Andmarruda\NfseNacional\Infra\Leiaute\LeiauteV102;
use Andmarruda\NfseNacional\Infra\Leiaute\ValidadorXsd;
use Andmarruda\NfseNacional\Nfse;
use Andmarruda\NfseNacional\Tests\Apoio\DpsMinima;
use Andmarruda\NfseNacional\Tests\Apoio\FixturesDeDps;
use Andmarruda\NfseNacional\Tests\Apoio\NfseSintetica;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * FF-05: toda NFS-e das fixtures (sintéticas, em `tests/Fixtures/xml/<leiaute>/`) valida no XSD,
 * é lida sem perda, devolve o XML byte a byte e a DPS interna re-serializada valida no XSD da DPS.
 */
final class NfseLidaTest extends TestCase
{
    /**
     * @return iterable<string, array{string}>
     */
    public static function arquivos(): iterable
    {
        foreach (glob(__DIR__ . '/../Fixtures/xml/*/nfse-*.xml') ?: [] as $arquivo) {
            yield basename(dirname($arquivo)) . '/' . basename($arquivo) => [$arquivo];
        }
    }

    public function test_ha_fixtures_nos_dois_leiautes(): void
    {
        $arquivos = array_keys(iterator_to_array(self::arquivos()));

        $this->assertGreaterThanOrEqual(15, count($arquivos));
        $this->assertNotEmpty(array_filter($arquivos, static fn(string $a): bool => str_starts_with($a, '1.01/')));
        $this->assertNotEmpty(array_filter($arquivos, static fn(string $a): bool => str_starts_with($a, '1.02/')));
    }

    #[DataProvider('arquivos')]
    public function test_valida_no_xsd_do_leiaute_detectado(string $arquivo): void
    {
        $xml = (string) file_get_contents($arquivo);
        $leiaute = DetectorDeLeiaute::padrao()->para($xml);

        $this->assertSame(basename(dirname($arquivo)), $leiaute->versao());
        (new ValidadorXsd())->validar($xml, $leiaute, 'NFSe');
        $this->addToAssertionCount(1);
    }

    #[DataProvider('arquivos')]
    public function test_le_a_nfse_e_devolve_o_xml_byte_a_byte(string $arquivo): void
    {
        $xml = (string) file_get_contents($arquivo);

        $nfse = Nfse::deXml($xml, alertas: ['aviso de teste']);

        $this->assertSame($xml, $nfse->xml());
        $this->assertSame(basename(dirname($arquivo)), $nfse->versaoDoLeiaute());
        $this->assertSame('NFS' . $nfse->chave()->valor(), $nfse->id()->valor());
        $this->assertSame('1', $nfse->numero());
        $this->assertSame('100', $nfse->situacao());
        $this->assertSame('2026-12-01T10:00:05-03:00', $nfse->processadaEm()->format('Y-m-d\TH:i:sP'));
        $this->assertSame(['aviso de teste'], $nfse->alertas());
        $this->assertSame($nfse->obterTexto('valores.vLiq'), $nfse->valores()->obterTexto('vLiq'));
        $this->assertSame('PRESTADOR DE TESTE LTDA', $nfse->emitente()->obterTexto('xNome'));
    }

    #[DataProvider('arquivos')]
    public function test_dps_interna_re_serializada_valida_no_xsd_da_dps(string $arquivo): void
    {
        $nfse = Nfse::deXml((string) file_get_contents($arquivo));
        $leiaute = DetectorDeLeiaute::padrao()->para($nfse->xml());

        $dps = $nfse->dps();
        $xml = $leiaute->serializar('DPS', $dps->paraArvore($nfse->versaoDoLeiaute()));

        (new ValidadorXsd())->validar($xml, $leiaute, 'DPS');
        $this->assertSame($nfse->obterTexto('DPS.infDPS.@Id'), $dps->obterTexto('@Id'));
    }

    #[DataProvider('arquivos')]
    public function test_ida_e_volta_pela_arvore_sem_perder_campo(string $arquivo): void
    {
        $xml = (string) file_get_contents($arquivo);
        $leiaute = DetectorDeLeiaute::padrao()->para($xml);

        $arvore = $leiaute->ler($xml);
        $reserializado = $leiaute->serializar('NFSe', $arvore);

        $this->assertEquals($arvore->todos(), $leiaute->ler($reserializado)->todos());
    }

    public function test_fixtures_commitadas_sao_as_que_o_gerador_produz(): void
    {
        $dps = FixturesDeDps::obter('01-simples-me-epp-tomador-pj');
        $esperado = NfseSintetica::xml($dps->paraArvore('1.02'), LeiauteV102::padrao()) . "\n";
        $this->assertSame($esperado, file_get_contents(__DIR__ . '/../Fixtures/xml/1.02/nfse-01-simples-me-epp-tomador-pj.xml'));

        $minima = NfseSintetica::xml(DpsMinima::arvore(), LeiauteV101::padrao(), '1.01') . "\n";
        $this->assertSame($minima, file_get_contents(__DIR__ . '/../Fixtures/xml/1.01/nfse-minima.xml'));
    }

    public function test_le_o_grupo_emitRepres_do_1_02(): void
    {
        $xml = (string) file_get_contents(__DIR__ . '/../Fixtures/xml/1.02/nfse-01-simples-me-epp-tomador-pj.xml');
        $comRepresentacao = str_replace('</emit><valores>', '</emit><emitRepres><indRepresentacao>1</indRepresentacao><CNPJ>11444777000161</CNPJ></emitRepres><valores>', $xml);
        $this->assertNotSame($xml, $comRepresentacao);

        $leiaute = LeiauteV102::padrao();
        (new ValidadorXsd())->validar($comRepresentacao, $leiaute, 'NFSe');
        $nfse = Nfse::deXml($comRepresentacao);

        $this->assertSame('11444777000161', $nfse->obterTexto('emitRepres.CNPJ'));
        $this->assertSame('1', $nfse->obterTexto('emitRepres.indRepresentacao'));
        $this->assertSame($comRepresentacao, $nfse->xml());
    }

    public function test_le_a_chave_conforme_a_formacao_do_leiaute(): void
    {
        $v102 = Nfse::deXml((string) file_get_contents(__DIR__ . '/../Fixtures/xml/1.02/nfse-01-simples-me-epp-tomador-pj.xml'));
        $v101 = Nfse::deXml((string) file_get_contents(__DIR__ . '/../Fixtures/xml/1.01/nfse-minima.xml'));

        $this->assertSame(FormacaoDaChave::V102, LeiauteV102::padrao()->formacaoDaChave());
        $this->assertSame(FormacaoDaChave::V101, LeiauteV101::padrao()->formacaoDaChave());
        $nova = LeiauteV102::padrao()->lerChave($v102->chave());
        $antiga = LeiauteV101::padrao()->lerChave($v101->chave()->valor());

        $this->assertSame('00900', $nova->serieDps());
        $this->assertSame('A1B2', $nova->codigoAleatorio());
        $this->assertSame('123456789', $antiga->codigoAleatorio());
        $this->assertNull($antiga->serieDps());
        $this->assertSame('3550308', $nova->municipio()->codigo());
    }

    public function test_detector_exige_versao_no_documento(): void
    {
        $this->expectException(RespostaInesperada::class);
        DetectorDeLeiaute::padrao()->para('<NFSe xmlns="http://www.sped.fazenda.gov.br/nfse"><infNFSe/></NFSe>');
    }

    public function test_detector_pede_atualizacao_quando_a_versao_nao_esta_instalada(): void
    {
        $this->expectException(ErroDeConfiguracao::class);
        $this->expectExceptionMessage('Atualize');
        DetectorDeLeiaute::padrao()->para('<NFSe xmlns="http://www.sped.fazenda.gov.br/nfse" versao="9.99"><infNFSe/></NFSe>');
    }

    public function test_xml_que_nao_e_nfse_e_recusado(): void
    {
        $dps = FixturesDeDps::obter('01-simples-me-epp-tomador-pj');
        $leiaute = LeiauteV102::padrao();
        $xml = $leiaute->serializar('DPS', $dps->paraArvore('1.02'));

        $this->expectException(RespostaInesperada::class);
        Nfse::deXml($xml, $leiaute);
    }
}
