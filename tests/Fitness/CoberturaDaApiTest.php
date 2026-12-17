<?php

declare(strict_types=1);

namespace Andmarruda\NfseNacional\Tests\Fitness;

use Andmarruda\NfseNacional\Dominio\Enums\MetodoHttp;
use Andmarruda\NfseNacional\Dominio\Enums\Sistema;
use Andmarruda\NfseNacional\Dominio\Enums\SituacaoDaOperacao;
use Andmarruda\NfseNacional\Dominio\Operacoes\CatalogoDeOperacoes;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * FF-01: todo método + path dos Swaggers está no catálogo ou na lista de exclusões com motivo.
 */
final class CoberturaDaApiTest extends TestCase
{
    private const RAIZ = __DIR__ . '/../../docs/referencia/openapi';

    /** Arquivo do Swagger (relativo a docs/referencia/openapi) => sistema. */
    private const SWAGGERS = [
        'sefin-nacional.json' => Sistema::Sefin,
        'adn-contribuintes.json' => Sistema::AdnContribuintes,
        'adn-parametrizacao.json' => Sistema::AdnParametrizacao,
        'adn.json' => Sistema::AdnRecepcao,
        'adn-cnc.json' => Sistema::CncRecepcao,
        'producao/Sefin-Nacional.json' => Sistema::Sefin,
        'producao/ADN-Contribuinte.json' => Sistema::AdnContribuintes,
        'producao/ADN-Municipio.json' => Sistema::AdnMunicipios,
        'producao/ADN-Parametros-Municipais.json' => Sistema::AdnParametrizacao,
        'producao/ADN-DANFSe.json' => Sistema::AdnDanfse,
        'producao/ADN-Recepcao.json' => Sistema::AdnRecepcao,
        'producao/CNC-Recepcao.json' => Sistema::CncRecepcao,
        'producao/CNC-Municipio.json' => Sistema::CncMunicipio,
        'producao/CNC-Consulta.json' => Sistema::CncConsulta,
        'homologacao/Sefin-Nacional.json' => Sistema::Sefin,
        'homologacao/ADN-Contribuinte.json' => Sistema::AdnContribuintes,
        'homologacao/ADN-Municipio.json' => Sistema::AdnMunicipios,
        'homologacao/ADN-Parametros-Municipais.json' => Sistema::AdnParametrizacao,
        'homologacao/ADN-DANFSe.json' => Sistema::AdnDanfse,
        'homologacao/ADN-Recepcao.json' => Sistema::AdnRecepcao,
        'homologacao/CNC-Recepcao.json' => Sistema::CncRecepcao,
        'homologacao/CNC-Municipio.json' => Sistema::CncMunicipio,
        'homologacao/CNC-Consulta.json' => Sistema::CncConsulta,
    ];

    /**
     * @return array<string, array{string, Sistema}>
     */
    public static function swaggers(): array
    {
        $casos = [];
        foreach (self::SWAGGERS as $arquivo => $sistema) {
            $casos[$arquivo] = [$arquivo, $sistema];
        }

        return $casos;
    }

    /**
     * @return list<array{MetodoHttp, string}>
     */
    private static function operacoesDo(string $arquivo): array
    {
        $json = file_get_contents(self::RAIZ . '/' . $arquivo);
        self::assertIsString($json, "Não leu {$arquivo}");

        $swagger = json_decode($json, true, 512, JSON_THROW_ON_ERROR);
        self::assertIsArray($swagger);
        $paths = $swagger['paths'] ?? [];
        self::assertIsArray($paths);

        $pares = [];
        foreach ($paths as $path => $metodos) {
            self::assertIsArray($metodos);
            foreach (array_keys($metodos) as $metodo) {
                $m = MetodoHttp::tryFrom(strtoupper((string) $metodo));
                if ($m !== null) {
                    $pares[] = [$m, (string) $path];
                }
            }
        }

        return $pares;
    }

    #[DataProvider('swaggers')]
    public function test_todo_metodo_e_path_do_swagger_esta_coberto(string $arquivo, Sistema $sistema): void
    {
        $faltando = [];
        foreach (self::operacoesDo($arquivo) as [$metodo, $path]) {
            $coberta = CatalogoDeOperacoes::buscar($sistema, $metodo, $path) !== null
                || CatalogoDeOperacoes::estaExcluida($sistema, $metodo, $path);
            if (! $coberta) {
                $faltando[] = "{$metodo->value} {$path}";
            }
        }

        $this->assertSame(
            [],
            $faltando,
            "O Swagger {$arquivo} ({$sistema->value}) tem operações fora do catálogo e das exclusões:\n  - "
                . implode("\n  - ", $faltando)
                . "\nAdicione-as em Operacao ou em CatalogoDeOperacoes::exclusoes() com motivo.",
        );
    }

    public function test_operacao_ativa_de_sistema_com_swagger_existe_no_swagger(): void
    {
        $existentes = [];
        foreach (self::SWAGGERS as $arquivo => $sistema) {
            foreach (self::operacoesDo($arquivo) as [$metodo, $path]) {
                $existentes[$sistema->value][] = $metodo->value . ' ' . CatalogoDeOperacoes::normalizar($path);
            }
        }

        $sobrando = [];
        foreach (CatalogoDeOperacoes::todas() as $operacao) {
            $sistema = $operacao->sistema()->value;
            if (! isset($existentes[$sistema])) {
                continue;
            }
            $chave = $operacao->metodo()->value . ' ' . CatalogoDeOperacoes::normalizar($operacao->path());
            $naoExiste = ! in_array($chave, $existentes[$sistema], true);
            if ($naoExiste && $operacao->situacao() !== SituacaoDaOperacao::DocumentadaInexistente) {
                $sobrando[] = "{$operacao->value}: {$chave}";
            }
        }

        $this->assertSame([], $sobrando, "Operações do catálogo que não existem no Swagger:\n  - " . implode("\n  - ", $sobrando));
    }

    public function test_exclusoes_tem_motivo(): void
    {
        foreach (CatalogoDeOperacoes::exclusoes() as $exclusao) {
            $this->assertNotSame('', trim($exclusao['motivo']));
        }
    }

    public function test_nao_ha_duas_operacoes_com_o_mesmo_metodo_e_path_no_sistema(): void
    {
        $vistos = [];
        foreach (CatalogoDeOperacoes::todas() as $operacao) {
            $chave = $operacao->sistema()->value . ' ' . $operacao->metodo()->value . ' ' . CatalogoDeOperacoes::normalizar($operacao->path());
            $this->assertArrayNotHasKey($chave, $vistos, "Duplicada: {$chave}");
            $vistos[$chave] = true;
        }
    }
}
