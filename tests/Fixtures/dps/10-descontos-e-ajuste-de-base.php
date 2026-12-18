<?php

declare(strict_types=1);

use Andmarruda\NfseNacional\Dominio\Valores\Aliquota;
use Andmarruda\NfseNacional\Tests\Apoio\DpsDeTeste;

/** Com descontos e ajuste de base. */
return DpsDeTeste::base()->naoOptanteDoSimples()->valor("2000.00")->descontoIncondicionado("100.00")->descontoCondicionado("50.00")->ajusteDeBase(Aliquota::de("10"))->aliquota("2.00");
