<?php

declare(strict_types=1);

namespace Andmarruda\NfseNacional\Tests\Unidade;

use Andmarruda\NfseNacional\Dominio\Erros\RespostaInesperada;
use Andmarruda\NfseNacional\Infra\Xml\Codec;
use Andmarruda\NfseNacional\Infra\Xml\LeitorXml;
use PHPUnit\Framework\TestCase;

final class CodecETest extends TestCase
{
    public function test_ida_e_volta(): void
    {
        $codec = new Codec();
        $xml = '<?xml version="1.0" encoding="UTF-8"?><DPS xmlns="http://www.sped.fazenda.gov.br/nfse"><x>áéí</x></DPS>';

        $this->assertSame($xml, $codec->descompactar($codec->compactar($xml)));
    }

    public function test_base64_invalido(): void
    {
        $this->expectException(RespostaInesperada::class);
        (new Codec())->descompactar('isto não é base64!!');
    }

    public function test_base64_vazio(): void
    {
        $this->expectException(RespostaInesperada::class);
        (new Codec())->descompactar('');
    }

    public function test_gzip_corrompido(): void
    {
        $this->expectException(RespostaInesperada::class);
        (new Codec())->descompactar(base64_encode('isto não é gzip'));
    }

    public function test_gzip_truncado(): void
    {
        $completo = (string) base64_decode((new Codec())->compactar(str_repeat('a', 5000)), true);
        $truncado = base64_encode(substr($completo, 0, (int) (strlen($completo) / 2)));

        $this->expectException(RespostaInesperada::class);
        (new Codec())->descompactar($truncado);
    }

    public function test_estouro_do_limite_descompactado(): void
    {
        $codec = new Codec(1000);
        $bomba = (new Codec())->compactar(str_repeat('0', 5_000_000));

        $this->expectException(RespostaInesperada::class);
        $this->expectExceptionMessage('limite');
        $codec->descompactar($bomba);
    }

    public function test_aceita_quebras_de_linha_nas_pontas(): void
    {
        $codec = new Codec();

        $this->assertSame('<a/>', $codec->descompactar("  \n" . $codec->compactar('<a/>') . "\n"));
    }

    public function test_leitor_le_xml_valido(): void
    {
        $doc = (new LeitorXml())->carregar('<a><b>1</b></a>');

        $this->assertSame('a', $doc->documentElement?->nodeName);
    }

    public function test_leitor_rejeita_doctype(): void
    {
        $this->expectException(RespostaInesperada::class);
        (new LeitorXml())->carregar('<?xml version="1.0"?><!DOCTYPE a [<!ENTITY x "y">]><a>&x;</a>');
    }

    public function test_leitor_rejeita_entidade_externa(): void
    {
        $xxe = '<?xml version="1.0"?><!DOCTYPE a [<!ENTITY x SYSTEM "file:///etc/passwd">]><a>&x;</a>';

        $this->expectException(RespostaInesperada::class);
        (new LeitorXml())->carregar($xxe);
    }

    public function test_leitor_rejeita_xml_mal_formado_e_vazio(): void
    {
        foreach (['<a><b></a>', '', 'texto', '<a>'] as $xml) {
            try {
                (new LeitorXml())->carregar($xml);
                $this->fail("Aceitou '{$xml}'.");
            } catch (RespostaInesperada) {
                $this->addToAssertionCount(1);
            }
        }
    }

    public function test_leitor_respeita_o_limite_de_tamanho(): void
    {
        $this->expectException(RespostaInesperada::class);
        (new LeitorXml(10))->carregar('<a>' . str_repeat('x', 100) . '</a>');
    }

    public function test_leitor_nao_vaza_estado_do_libxml(): void
    {
        $antes = libxml_use_internal_errors();
        try {
            (new LeitorXml())->carregar('<a>');
        } catch (RespostaInesperada) {
        }

        $this->assertSame($antes, libxml_use_internal_errors());
    }
}
