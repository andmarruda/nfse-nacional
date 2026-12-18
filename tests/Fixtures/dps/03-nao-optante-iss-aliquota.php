<?php

declare(strict_types=1);

use Andmarruda\NfseNacional\Tests\Apoio\DpsDeTeste;

/** Não optante do Simples, ISS tributável com alíquota. */
return DpsDeTeste::base()->naoOptanteDoSimples()->aliquota("5.00")->valor("10000.00")->totalDeTributos("1000.00", "0.00", "500.00");
