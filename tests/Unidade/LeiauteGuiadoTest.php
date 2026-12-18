<?php

declare(strict_types=1);

namespace Andmarruda\NfseNacional\Tests\Unidade;

use Andmarruda\NfseNacional\Dominio\Erros\CampoNaoSuportadoNoLeiaute;
use Andmarruda\NfseNacional\Dominio\Erros\ErroDeValidacao;
use Andmarruda\NfseNacional\Dominio\Erros\RespostaInesperada;
use Andmarruda\NfseNacional\Dominio\Erros\XmlForaDoSchema;
use Andmarruda\NfseNacional\Dominio\Leiaute\CampoIndisponivel;
use Andmarruda\NfseNacional\Dominio\Leiaute\MetadadosDoLeiaute;
use Andmarruda\NfseNacional\Dominio\Leiaute\RenomearCampo;
use Andmarruda\NfseNacional\Ferramentas\GeradorDeLeiaute;
use Andmarruda\NfseNacional\Infra\Leiaute\CarregadorDeMetadados;
use Andmarruda\NfseNacional\Infra\Leiaute\LeiauteGuiadoPorMetadados;
use Andmarruda\NfseNacional\Infra\Leiaute\LeiauteV101;
use Andmarruda\NfseNacional\Infra\Leiaute\ValidadorXsd;
use Andmarruda\NfseNacional\Tests\Apoio\DpsMinima;
use PHPUnit\Framework\TestCase;

final class LeiauteGuiadoTest extends TestCase
{
    private string $pasta = '';

    protected function tearDown(): void
    {
        if ($this->pasta !== '') {
            foreach (glob($this->pasta . '/*') ?: [] as $arquivo) {
                unlink($arquivo);
            }
            rmdir($this->pasta);
        }
    }

    public function test_dps_minima_serializa_sem_prefixo_e_valida_no_xsd_1_01(): void
    {
        $leiaute = LeiauteV101::padrao();
        $xml = $leiaute->serializar('DPS', DpsMinima::arvore());

        $this->assertStringStartsWith('<DPS xmlns="http://www.sped.fazenda.gov.br/nfse" versao="1.01"><infDPS Id="DPS', $xml);
        $this->assertStringNotContainsString('<?xml', $xml);
        $this->assertStringNotContainsString('ns0:', $xml);
        $this->assertStringContainsString('ação &amp; reação', $xml);

        (new ValidadorXsd())->validar($xml, $leiaute, 'DPS');
        $this->addToAssertionCount(1);
    }

    public function test_ler_devolve_a_mesma_arvore(): void
    {
        $leiaute = LeiauteV101::padrao();
        $lida = $leiaute->ler($leiaute->serializar('DPS', DpsMinima::arvore()));

        $this->assertEquals(DpsMinima::arvore()->todos(), $lida->todos());
    }

    public function test_metadados_do_pacote(): void
    {
        $leiaute = LeiauteV101::padrao();

        $this->assertSame('1.01', $leiaute->versao());
        $this->assertSame('1.01', $leiaute->pacoteXsd());
        $this->assertFileExists($leiaute->arquivoXsd('DPS'));
    }

    public function test_duas_opcoes_de_um_choice_dao_erro_de_validacao(): void
    {
        $arvore = DpsMinima::arvore()->com('infDPS.toma.CPF', '12345678909');

        $this->expectException(ErroDeValidacao::class);
        $this->expectExceptionMessage('Só um destes campos');
        LeiauteV101::padrao()->serializar('DPS', $arvore);
    }

    public function test_campo_inexistente_no_leiaute(): void
    {
        $this->expectException(CampoNaoSuportadoNoLeiaute::class);
        $this->expectExceptionMessage('infDPS.campoQueNaoExiste');
        LeiauteV101::padrao()->serializar('DPS', DpsMinima::arvore()->com('infDPS.campoQueNaoExiste', 'x'));
    }

    public function test_assinatura_e_ignorada_ao_ler(): void
    {
        $leiaute = LeiauteV101::padrao();
        $xml = $leiaute->serializar('DPS', DpsMinima::arvore());
        $assinado = str_replace('</DPS>', '<Signature xmlns="http://www.w3.org/2000/09/xmldsig#"><SignedInfo/></Signature></DPS>', $xml);

        $this->assertEquals(DpsMinima::arvore()->todos(), $leiaute->ler($assinado)->todos());
    }

    public function test_ler_rejeita_elemento_e_namespace_desconhecidos(): void
    {
        $leiaute = LeiauteV101::padrao();
        $xml = $leiaute->serializar('DPS', DpsMinima::arvore());

        try {
            $leiaute->ler(str_replace('<tpAmb>', '<novoCampo>1</novoCampo><tpAmb>', $xml));
            $this->fail('Deveria rejeitar');
        } catch (RespostaInesperada $e) {
            $this->assertStringContainsString("'novoCampo'", $e->getMessage());
            $this->assertStringContainsString('1.01', $e->getMessage());
        }

        $this->expectException(RespostaInesperada::class);
        $leiaute->ler(str_replace('http://www.sped.fazenda.gov.br/nfse', 'http://outro/ns', $xml));
    }

    public function test_erros_do_xsd_em_portugues_com_caminho_e_leiaute(): void
    {
        $leiaute = LeiauteV101::padrao();
        $xml = $leiaute->serializar('DPS', DpsMinima::arvore()->com('infDPS.tpAmb', '7')->com('infDPS.dCompet', '01/12/2026'));

        try {
            (new ValidadorXsd())->validar($xml, $leiaute, 'DPS');
            $this->fail('Deveria falhar');
        } catch (XmlForaDoSchema $e) {
            $this->assertStringContainsString('leiaute 1.01', $e->getMessage());
            $this->assertStringContainsString('Campo infDPS.tpAmb', $e->getMessage());
            $this->assertStringContainsString('Campo infDPS.dCompet', $e->getMessage());
            $this->assertStringNotContainsString('Element ', $e->getMessage());
        }
    }

    public function test_campo_obrigatorio_ausente(): void
    {
        $leiaute = LeiauteV101::padrao();
        $xml = $leiaute->serializar('DPS', DpsMinima::arvore()->sem('infDPS.prest.CNPJ'));

        $this->expectException(XmlForaDoSchema::class);
        $this->expectExceptionMessage('Campo infDPS.prest');
        (new ValidadorXsd())->validar($xml, $leiaute, 'DPS');
    }

    public function test_serie_oficial_com_ancoras_nao_gera_falso_negativo_mas_valor_ruim_sim(): void
    {
        $leiaute = LeiauteV101::padrao();
        (new ValidadorXsd())->validar($leiaute->serializar('DPS', DpsMinima::arvore()->com('infDPS.serie', '00001')), $leiaute, 'DPS');

        $this->expectException(XmlForaDoSchema::class);
        (new ValidadorXsd())->validar($leiaute->serializar('DPS', DpsMinima::arvore()->com('infDPS.serie', '123456')), $leiaute, 'DPS');
    }

    public function test_leiaute_variante_renomeando_campo_sem_tocar_no_resto(): void
    {
        $origem = CarregadorDeMetadados::pastaDosXsd('1.01');
        $this->pasta = sys_get_temp_dir() . '/nfse-var-' . bin2hex(random_bytes(4));
        mkdir($this->pasta);

        foreach (glob($origem . '/*.xsd') ?: [] as $arquivo) {
            $conteudo = (string) file_get_contents($arquivo);
            $conteudo = str_replace('name="dCompet"', 'name="dCompetencia"', $conteudo);
            file_put_contents($this->pasta . '/' . basename($arquivo), $conteudo);
        }

        /** @var array<string, mixed> $dados */
        $dados = (new GeradorDeLeiaute())->gerar($this->pasta);
        $variante = new LeiauteGuiadoPorMetadados(
            new MetadadosDoLeiaute($dados),
            $this->pasta,
            [new RenomearCampo('infDPS.dCompet', 'dCompetencia')],
        );

        $xml = $variante->serializar('DPS', DpsMinima::arvore());

        $this->assertStringContainsString('<dCompetencia>2026-12-01</dCompetencia>', $xml);
        $this->assertStringNotContainsString('<dCompet>', $xml);
        (new ValidadorXsd())->validar($xml, $variante, 'DPS');
        $this->assertSame('2026-12-01', $variante->ler($xml)->obterTexto('infDPS.dCompet'));
    }

    public function test_campo_indisponivel_no_leiaute(): void
    {
        $leiaute = new LeiauteGuiadoPorMetadados(
            CarregadorDeMetadados::carregar('1.01'),
            CarregadorDeMetadados::pastaDosXsd('1.01'),
            [new CampoIndisponivel('infDPS.serv.cServ.xDescServ', 'não existe neste leiaute')],
        );

        $this->expectException(CampoNaoSuportadoNoLeiaute::class);
        $leiaute->serializar('DPS', DpsMinima::arvore());
    }

    public function test_pacote_inexistente_e_nome_malicioso(): void
    {
        $this->expectException(\Andmarruda\NfseNacional\Dominio\Erros\ErroDeConfiguracao::class);
        CarregadorDeMetadados::carregar('../../etc');
    }
}
