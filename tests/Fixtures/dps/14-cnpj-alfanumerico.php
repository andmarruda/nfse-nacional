<?php

declare(strict_types=1);

use Andmarruda\NfseNacional\Dominio\Valores\CodigoMunicipio;
use Andmarruda\NfseNacional\Dominio\Valores\IdDps;
use Andmarruda\NfseNacional\Dominio\Valores\Inscricao;
use Andmarruda\NfseNacional\Tests\Apoio\DpsDeTeste;

/** Prestador e tomador com CNPJ alfanumérico. */
return (static function () {
    $dps = DpsDeTeste::base()
        ->id(IdDps::montar(CodigoMunicipio::de(DpsDeTeste::MUNICIPIO), Inscricao::de("12ABC34501DE35"), 900, 1))
        ->prestador(cnpj: "12ABC34501DE35")
        ->tomador(cnpj: "12.ABC.345/01DE-35", nome: "Alfanumérica Ltda");

    return $dps;
})();
