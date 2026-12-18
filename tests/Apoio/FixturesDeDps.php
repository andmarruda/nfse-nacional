<?php

declare(strict_types=1);

namespace Andmarruda\NfseNacional\Tests\Apoio;

use Andmarruda\NfseNacional\Dps;
use RuntimeException;

/** Carrega as fixtures de `tests/Fixtures/dps/*.php`; cada arquivo devolve um {@see Dps}. */
final class FixturesDeDps
{
    /**
     * @return array<string, Dps> nome do arquivo (sem extensão) => DPS
     */
    public static function todas(): array
    {
        $arquivos = glob(__DIR__ . '/../Fixtures/dps/*.php') ?: [];
        sort($arquivos);

        $fixtures = [];
        foreach ($arquivos as $arquivo) {
            $dps = require $arquivo;
            if (! $dps instanceof Dps) {
                throw new RuntimeException("A fixture {$arquivo} deve devolver um Dps.");
            }
            $fixtures[basename($arquivo, '.php')] = $dps;
        }

        return $fixtures;
    }

    /**
     * @return list<string>
     */
    public static function nomes(): array
    {
        return array_keys(self::todas());
    }

    public static function obter(string $nome): Dps
    {
        return self::todas()[$nome] ?? throw new RuntimeException("Fixture inexistente: {$nome}");
    }
}
