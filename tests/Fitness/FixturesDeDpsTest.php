<?php

declare(strict_types=1);

namespace Andmarruda\NfseNacional\Tests\Fitness;

use Andmarruda\NfseNacional\Dominio\Contratos\Leiaute;
use Andmarruda\NfseNacional\Dominio\Erros\CampoNaoSuportadoNoLeiaute;
use Andmarruda\NfseNacional\Infra\Leiaute\LeiauteV101;
use Andmarruda\NfseNacional\Infra\Leiaute\LeiauteV102;
use Andmarruda\NfseNacional\Infra\Leiaute\ValidadorXsd;
use Andmarruda\NfseNacional\Tests\Apoio\FixturesDeDps;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * FF-03: o conjunto de fixtures de DPS valida em todos os leiautes em que cada fixture é suportada;
 * as não suportadas falham com `CampoNaoSuportadoNoLeiaute`, nunca com XML inválido (SPEC-04).
 *
 * `suportadasNo101()` lista as fixtures que o leiaute 1.01 serializa. Hoje nenhuma, porque o
 * `LeiauteV101` ainda não tem os ajustes 1.02 → 1.01 (T-028), que ampliam esta lista.
 */
final class FixturesDeDpsTest extends TestCase
{
    /**
     * @return list<string>
     */
    private static function suportadasNo101(): array
    {
        return [];
    }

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

    #[DataProvider('fixtures')]
    public function test_no_leiaute_1_01_valida_ou_e_recusada_sem_gerar_xml_invalido(string $nome): void
    {
        $leiaute = LeiauteV101::padrao();
        $arvore = FixturesDeDps::obter($nome)->paraArvore('1.01');

        if (in_array($nome, self::suportadasNo101(), true)) {
            $this->serializarEValidar($arvore, $leiaute);
            $this->addToAssertionCount(1);

            return;
        }

        $this->expectException(CampoNaoSuportadoNoLeiaute::class);
        $leiaute->serializar('DPS', $arvore);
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
