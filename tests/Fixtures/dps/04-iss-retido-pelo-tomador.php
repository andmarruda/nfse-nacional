<?php

declare(strict_types=1);

use Andmarruda\NfseNacional\Dominio\Enums\TipoRetencaoIssqn;
use Andmarruda\NfseNacional\Tests\Apoio\DpsDeTeste;

/** ISS retido pelo tomador. */
return DpsDeTeste::base()->naoOptanteDoSimples()->aliquota("2.50")->issRetido(TipoRetencaoIssqn::RetidoPeloTomador)->valor("8000.00");
