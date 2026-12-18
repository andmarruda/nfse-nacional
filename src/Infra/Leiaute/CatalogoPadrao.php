<?php

declare(strict_types=1);

namespace Andmarruda\NfseNacional\Infra\Leiaute;

use Andmarruda\NfseNacional\Dominio\Leiaute\CatalogoDeCaminhos;

/**
 * Catálogo de caminhos da DPS montado com todos os pacotes de leiaute instalados, construído
 * uma vez por processo.
 */
final class CatalogoPadrao
{
    private static ?CatalogoDeCaminhos $dps = null;

    public static function dps(): CatalogoDeCaminhos
    {
        return self::$dps ??= new CatalogoDeCaminhos(array_map(
            CarregadorDeMetadados::carregar(...),
            ['1.01', '1.02-20261208'],
        ));
    }
}
