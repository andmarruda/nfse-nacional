<?php

declare(strict_types=1);

/**
 * Regenera `tests/Fixtures/xml/<leiaute>/nfse-*.xml` a partir das fixtures de DPS (T-023).
 * Os XMLs são SINTÉTICOS: nada veio da Sefin, e a chave e a assinatura são inventadas.
 *
 * Uso: php tools/gerar-fixtures-nfse.php
 */

use Andmarruda\NfseNacional\Infra\Leiaute\LeiauteV101;
use Andmarruda\NfseNacional\Infra\Leiaute\LeiauteV102;
use Andmarruda\NfseNacional\Tests\Apoio\DpsMinima;
use Andmarruda\NfseNacional\Tests\Apoio\FixturesDeDps;
use Andmarruda\NfseNacional\Tests\Apoio\NfseSintetica;

require __DIR__ . '/../vendor/autoload.php';

$raiz = __DIR__ . '/../tests/Fixtures/xml';

$escrever = static function (string $pasta, string $nome, string $xml) use ($raiz): void {
    if (! is_dir("{$raiz}/{$pasta}")) {
        mkdir("{$raiz}/{$pasta}", 0775, true);
    }
    file_put_contents("{$raiz}/{$pasta}/{$nome}.xml", $xml . "\n");
    echo "{$pasta}/{$nome}.xml\n";
};

$v102 = LeiauteV102::padrao();
foreach (FixturesDeDps::todas() as $nome => $dps) {
    $escrever('1.02', 'nfse-' . $nome, NfseSintetica::xml($dps->paraArvore('1.02'), $v102));
}

$v101 = LeiauteV101::padrao();
$escrever('1.01', 'nfse-minima', NfseSintetica::xml(DpsMinima::arvore(), $v101, '1.01'));
