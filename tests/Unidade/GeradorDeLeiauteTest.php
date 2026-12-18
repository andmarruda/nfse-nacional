<?php

declare(strict_types=1);

namespace Andmarruda\NfseNacional\Tests\Unidade;

use Andmarruda\NfseNacional\Ferramentas\GeradorDeLeiaute;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use RuntimeException;

final class GeradorDeLeiauteTest extends TestCase
{
    private string $pasta = '';

    protected function setUp(): void
    {
        $this->pasta = sys_get_temp_dir() . '/nfse-xsd-' . bin2hex(random_bytes(4));
        mkdir($this->pasta);
    }

    protected function tearDown(): void
    {
        foreach (glob($this->pasta . '/*') ?: [] as $arquivo) {
            unlink($arquivo);
        }
        rmdir($this->pasta);
    }

    /**
     * @param  array<string, string>  $extras  arquivos adicionais (nome => conteúdo completo)
     * @return array<string, mixed>
     */
    private function gerar(string $corpo, array $extras = []): array
    {
        file_put_contents($this->pasta . '/DPS_v9.99.xsd', $this->schema($corpo));
        foreach ($extras as $nome => $conteudo) {
            file_put_contents($this->pasta . '/' . $nome, $conteudo);
        }

        return (new GeradorDeLeiaute())->gerar($this->pasta);
    }

    private function schema(string $corpo): string
    {
        return '<?xml version="1.0" encoding="UTF-8"?>'
            . '<xs:schema xmlns:xs="http://www.w3.org/2001/XMLSchema" xmlns:ds="http://www.w3.org/2000/09/xmldsig#" xmlns="http://www.sped.fazenda.gov.br/nfse" targetNamespace="http://www.sped.fazenda.gov.br/nfse" elementFormDefault="qualified">'
            . $corpo . '</xs:schema>';
    }

    public function test_sequence_com_ocorrencias_e_ordem(): void
    {
        $m = $this->gerar('<xs:element name="DPS" type="TCA"/><xs:complexType name="TCA"><xs:sequence>
            <xs:element name="b" type="xs:string"/>
            <xs:element name="a" type="xs:string" minOccurs="0"/>
            <xs:element name="c" type="xs:string" minOccurs="0" maxOccurs="unbounded"/>
            <xs:element name="d" type="xs:string" minOccurs="2" maxOccurs="5"/>
        </xs:sequence></xs:complexType>');

        $this->assertSame('9.99', $m['versao']);
        $this->assertSame(['DPS' => 'TCA'], $m['raizes']);
        $this->assertSame([
            ['nome' => 'b', 'tipo' => 'xs:string', 'min' => 1, 'max' => 1],
            ['nome' => 'a', 'tipo' => 'xs:string', 'min' => 0, 'max' => 1],
            ['nome' => 'c', 'tipo' => 'xs:string', 'min' => 0, 'max' => null],
            ['nome' => 'd', 'tipo' => 'xs:string', 'min' => 2, 'max' => 5],
        ], $m['tipos']['TCA']['elementos']);
    }

    public function test_choice_e_sequence_aninhada(): void
    {
        $m = $this->gerar('<xs:complexType name="TCA"><xs:sequence>
            <xs:element name="x" type="xs:string"/>
            <xs:choice minOccurs="0">
                <xs:element name="y" type="xs:string"/>
                <xs:sequence><xs:element name="z1" type="xs:string"/><xs:element name="z2" type="xs:string"/></xs:sequence>
            </xs:choice>
        </xs:sequence></xs:complexType>');

        $escolha = $m['tipos']['TCA']['elementos'][1]['escolha'];
        $this->assertSame(0, $escolha['min']);
        $this->assertSame('y', $escolha['opcoes'][0]['nome']);
        $this->assertSame(['z1', 'z2'], array_column($escolha['opcoes'][1]['sequencia']['itens'], 'nome'));
    }

    public function test_choice_no_topo_do_tipo(): void
    {
        $m = $this->gerar('<xs:complexType name="TCA"><xs:choice><xs:element name="p" type="xs:string"/><xs:element name="q" type="xs:string"/></xs:choice></xs:complexType>');

        $this->assertCount(1, $m['tipos']['TCA']['elementos']);
        $this->assertSame(['p', 'q'], array_column($m['tipos']['TCA']['elementos'][0]['escolha']['opcoes'], 'nome'));
    }

    public function test_tipos_anonimos_viram_entradas_com_nome_do_pai(): void
    {
        $m = $this->gerar('<xs:complexType name="TCA"><xs:sequence>
            <xs:element name="grupo"><xs:complexType><xs:sequence><xs:element name="n"><xs:simpleType><xs:restriction base="xs:string"><xs:maxLength value="3"/></xs:restriction></xs:simpleType></xs:element></xs:sequence></xs:complexType></xs:element>
        </xs:sequence></xs:complexType>');

        $this->assertSame('TCA.grupo', $m['tipos']['TCA']['elementos'][0]['tipo']);
        $this->assertSame('TCA.grupo.n', $m['tipos']['TCA.grupo']['elementos'][0]['tipo']);
        $this->assertSame(3, $m['simples']['TCA.grupo.n']['max']);
    }

    public function test_atributos(): void
    {
        $m = $this->gerar('<xs:complexType name="TCA"><xs:sequence><xs:element name="x" type="xs:string"/></xs:sequence>
            <xs:attribute name="Id" type="TSId" use="required"/><xs:attribute name="versao" type="xs:string"/></xs:complexType>
            <xs:simpleType name="TSId"><xs:restriction base="xs:string"/></xs:simpleType>');

        $this->assertSame([
            ['nome' => 'Id', 'tipo' => 'TSId', 'uso' => 'required'],
            ['nome' => 'versao', 'tipo' => 'xs:string', 'uso' => 'optional'],
        ], $m['tipos']['TCA']['atributos']);
    }

    public function test_facetas_de_tipo_simples(): void
    {
        $m = $this->gerar('
            <xs:simpleType name="TSEnum"><xs:restriction base="xs:string"><xs:enumeration value="1"><xs:annotation><xs:documentation>um</xs:documentation></xs:annotation></xs:enumeration><xs:enumeration value="2"/></xs:restriction></xs:simpleType>
            <xs:simpleType name="TSPad"><xs:restriction base="xs:string"><xs:whiteSpace value="preserve"/><xs:pattern value="[0-9]{3}"/><xs:pattern value="[A-Z]+\\\'"/></xs:restriction></xs:simpleType>
            <xs:simpleType name="TSTam"><xs:restriction base="TSPad"><xs:minLength value="1"/><xs:maxLength value="9"/><xs:length value="5"/></xs:restriction></xs:simpleType>');

        $this->assertSame(['1', '2'], $m['simples']['TSEnum']['enum']);
        $this->assertSame(['[0-9]{3}', "[A-Z]+\\'"], $m['simples']['TSPad']['padroes']);
        $this->assertSame('preserve', $m['simples']['TSPad']['espaco']);
        $this->assertSame(['base' => 'TSPad', 'min' => 1, 'max' => 9, 'tamanho' => 5], array_intersect_key($m['simples']['TSTam'], array_flip(['base', 'min', 'max', 'tamanho'])));
        $this->assertNull($m['simples']['TSTam']['enum']);
    }

    public function test_include_ref_para_assinatura_e_import(): void
    {
        $outro = $this->schema('<xs:complexType name="TCB"><xs:sequence><xs:element name="k" type="xs:string"/></xs:sequence></xs:complexType>');
        $m = $this->gerar('<xs:import namespace="http://www.w3.org/2000/09/xmldsig#" schemaLocation="xmldsig.xsd"/><xs:include schemaLocation="tipos.xsd"/>
            <xs:complexType name="TCA"><xs:sequence><xs:element name="b" type="TCB"/><xs:element ref="ds:Signature" minOccurs="0"/></xs:sequence></xs:complexType>', ['tipos.xsd' => $outro, 'xmldsig.xsd' => '<x/>']);

        $this->assertArrayHasKey('TCB', $m['tipos']);
        $this->assertSame(['nome' => 'Signature', 'ref' => 'ds:Signature', 'min' => 0, 'max' => 1], $m['tipos']['TCA']['elementos'][1]);
    }

    public function test_e_deterministico_e_ordena_os_tipos(): void
    {
        $xsd = '<xs:complexType name="TCZ"><xs:sequence><xs:element name="b" type="xs:string"/></xs:sequence></xs:complexType><xs:complexType name="TCA"><xs:sequence><xs:element name="a" type="xs:string"/></xs:sequence></xs:complexType>';
        $primeiro = $this->gerar($xsd);
        $gerador = new GeradorDeLeiaute();

        $this->assertSame($gerador->exportar($primeiro), $gerador->exportar($this->gerar($xsd)));
        $this->assertSame(['TCA', 'TCZ'], array_keys($primeiro['tipos']));
    }

    public function test_exportacao_e_php_valido_e_reproduz_os_dados(): void
    {
        $m = $this->gerar('<xs:simpleType name="TS"><xs:restriction base="xs:string"><xs:pattern value="a\\\'b"/><xs:enumeration value="ç &amp; ã"/></xs:restriction></xs:simpleType>');
        $arquivo = $this->pasta . '/saida.php';
        file_put_contents($arquivo, (new GeradorDeLeiaute())->exportar($m));

        $this->assertSame($m, require $arquivo);
        unlink($arquivo);
    }

    /**
     * @return array<string, array{string, string}>
     */
    public static function construcoesNaoSuportadas(): array
    {
        return [
            'xs:any' => ['<xs:complexType name="T"><xs:sequence><xs:any/></xs:sequence></xs:complexType>', 'any'],
            'xs:all' => ['<xs:complexType name="T"><xs:all><xs:element name="a" type="xs:string"/></xs:all></xs:complexType>', 'complexType'],
            'complexContent' => ['<xs:complexType name="T"><xs:complexContent><xs:extension base="X"/></xs:complexContent></xs:complexType>', 'complexType'],
            'simpleContent' => ['<xs:complexType name="T"><xs:simpleContent><xs:extension base="xs:string"/></xs:simpleContent></xs:complexType>', 'complexType'],
            'union' => ['<xs:simpleType name="T"><xs:union memberTypes="xs:string xs:int"/></xs:simpleType>', 'restriction'],
            'list' => ['<xs:simpleType name="T"><xs:list itemType="xs:string"/></xs:simpleType>', 'restriction'],
            'faceta totalDigits' => ['<xs:simpleType name="T"><xs:restriction base="xs:decimal"><xs:totalDigits value="5"/></xs:restriction></xs:simpleType>', 'totalDigits'],
            'faceta minInclusive' => ['<xs:simpleType name="T"><xs:restriction base="xs:int"><xs:minInclusive value="1"/></xs:restriction></xs:simpleType>', 'minInclusive'],
            'element sem tipo' => ['<xs:complexType name="T"><xs:sequence><xs:element name="a"/></xs:sequence></xs:complexType>', 'anyType'],
            'element com default' => ['<xs:complexType name="T"><xs:sequence><xs:element name="a" type="xs:string" default="x"/></xs:sequence></xs:complexType>', 'default'],
            'element nillable' => ['<xs:complexType name="T"><xs:sequence><xs:element name="a" type="xs:string" nillable="true"/></xs:sequence></xs:complexType>', 'nillable'],
            'attribute com fixed' => ['<xs:complexType name="T"><xs:attribute name="a" type="xs:string" fixed="x"/></xs:complexType>', 'fixed'],
            'attribute prohibited' => ['<xs:complexType name="T"><xs:attribute name="a" type="xs:string" use="prohibited"/></xs:complexType>', 'prohibited'],
            'group' => ['<xs:group name="G"><xs:sequence><xs:element name="a" type="xs:string"/></xs:sequence></xs:group>', 'não suportado'],
            'faceta com fixed' => ['<xs:simpleType name="T"><xs:restriction base="xs:string"><xs:maxLength value="3" fixed="true"/></xs:restriction></xs:simpleType>', 'fixed'],
            'minOccurs inválido' => ['<xs:complexType name="T"><xs:sequence><xs:element name="a" type="xs:string" minOccurs="x"/></xs:sequence></xs:complexType>', 'inteiro'],
            'prefixo desconhecido' => ['<xs:complexType name="T"><xs:sequence><xs:element name="a" type="zz:string"/></xs:sequence></xs:complexType>', 'prefixo'],
        ];
    }

    #[DataProvider('construcoesNaoSuportadas')]
    public function test_construcao_nao_suportada_faz_o_gerador_falhar(string $xsd, string $trecho): void
    {
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessageMatches('/XSD não suportado em DPS_v9\.99\.xsd:\d+ .*' . preg_quote($trecho, '/') . '/');
        $this->gerar($xsd);
    }

    public function test_include_ausente_falha(): void
    {
        $this->expectException(RuntimeException::class);
        $this->gerar('<xs:include schemaLocation="nao-existe.xsd"/>');
    }

    public function test_pasta_sem_xsd_ou_sem_versao_falha(): void
    {
        $this->expectException(RuntimeException::class);
        (new GeradorDeLeiaute())->gerar($this->pasta);
    }

    public function test_tipo_duplicado_com_conteudo_diferente_falha(): void
    {
        $outro = $this->schema('<xs:simpleType name="TS"><xs:restriction base="xs:string"><xs:maxLength value="9"/></xs:restriction></xs:simpleType>');

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('definido duas vezes');
        $this->gerar('<xs:simpleType name="TS"><xs:restriction base="xs:string"><xs:maxLength value="3"/></xs:restriction></xs:simpleType>', ['outro.xsd' => $outro]);
    }

    public function test_namespace_diferente_entre_arquivos_falha(): void
    {
        $outro = '<xs:schema xmlns:xs="http://www.w3.org/2001/XMLSchema" targetNamespace="urn:outro"/>';

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('targetNamespace');
        $this->gerar('<xs:simpleType name="TS"><xs:restriction base="xs:string"/></xs:simpleType>', ['outro.xsd' => $outro]);
    }
}
