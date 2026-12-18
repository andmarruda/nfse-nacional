<?php

declare(strict_types=1);

namespace Andmarruda\NfseNacional\Tests\Fitness;

use Andmarruda\NfseNacional\Ferramentas\GeradorDeLeiaute;
use DOMDocument;
use DOMXPath;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * FF-06: metadados versionados == saída do gerador, byte a byte, para todos os pacotes.
 */
final class GeradorDeLeiauteRealTest extends TestCase
{
    private const RAIZ = __DIR__ . '/../..';

    /**
     * @return array<string, array{string}>
     */
    public static function pacotes(): array
    {
        $lista = [];
        foreach (glob(self::RAIZ . '/resources/xsd/*', GLOB_ONLYDIR) ?: [] as $pasta) {
            $lista[basename($pasta)] = [basename($pasta)];
        }

        return $lista;
    }

    #[DataProvider('pacotes')]
    public function test_metadados_versionados_sao_o_que_o_gerador_produz(string $pacote): void
    {
        $gerador = new GeradorDeLeiaute();
        $esperado = $gerador->exportar($gerador->gerar(self::RAIZ . '/resources/xsd/' . $pacote));
        $arquivo = self::RAIZ . '/resources/leiautes/' . $pacote . '.php';

        $this->assertFileExists($arquivo, "Rode `composer gerar-leiautes` e versione {$arquivo}.");
        $this->assertSame($esperado, file_get_contents($arquivo), "resources/leiautes/{$pacote}.php está desatualizado: rode `composer gerar-leiautes`.");
    }

    #[DataProvider('pacotes')]
    public function test_quantidade_de_tipos_confere_com_os_xsd(string $pacote): void
    {
        $complexos = 0;
        $simples = 0;
        foreach (glob(self::RAIZ . '/resources/xsd/' . $pacote . '/*.xsd') ?: [] as $arquivo) {
            if (str_starts_with(basename($arquivo), 'xmldsig')) {
                continue;
            }
            $dom = new DOMDocument();
            $dom->load($arquivo);
            $xpath = new DOMXPath($dom);
            $xpath->registerNamespace('xs', 'http://www.w3.org/2001/XMLSchema');
            $complexos += $this->contar($xpath, '/xs:schema/xs:complexType/@name');
            $simples += $this->contar($xpath, '/xs:schema/xs:simpleType/@name');
        }

        /** @var array{tipos: array<string, mixed>, simples: array<string, mixed>} $meta */
        $meta = require self::RAIZ . '/resources/leiautes/' . $pacote . '.php';
        $nomeados = static fn(array $tipos): int => count(array_filter(array_keys($tipos), static fn(string $n): bool => ! str_contains($n, '.')));

        $this->assertSame($complexos, $nomeados($meta['tipos']));
        $this->assertSame($simples, $nomeados($meta['simples']));
    }

    private function contar(DOMXPath $xpath, string $consulta): int
    {
        $nos = $xpath->query($consulta);

        return $nos === false ? 0 : $nos->length;
    }

    public function test_tcinfdps_na_ordem_do_arquivo_e_raizes_do_1_01(): void
    {
        /** @var array{raizes: array<string, string>, tipos: array<string, array{elementos: list<array<string, mixed>>}>} $meta */
        $meta = require self::RAIZ . '/resources/leiautes/1.01.php';

        $dom = new DOMDocument();
        $dom->load(self::RAIZ . '/resources/xsd/1.01/tiposComplexos_v1.01.xsd');
        $xpath = new DOMXPath($dom);
        $xpath->registerNamespace('xs', 'http://www.w3.org/2001/XMLSchema');
        $nos = $xpath->query('/xs:schema/xs:complexType[@name="TCInfDPS"]/xs:sequence/xs:element/@name');
        $doXsd = [];
        foreach ($nos === false ? [] : $nos as $no) {
            $doXsd[] = $no->nodeValue;
        }

        $dosMetadados = [];
        foreach ($meta['tipos']['TCInfDPS']['elementos'] as $item) {
            if (isset($item['nome'])) {
                $dosMetadados[] = $item['nome'];
            }
        }

        $this->assertNotSame([], $doXsd);
        $this->assertSame($doXsd, $dosMetadados);
        $this->assertSame('TCDPS', $meta['raizes']['DPS']);
        $this->assertSame('TCNFSe', $meta['raizes']['NFSe']);
    }
}
