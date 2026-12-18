<?php

declare(strict_types=1);

use Andmarruda\NfseNacional\Tests\Apoio\DpsDeTeste;

/** MEI. */
return DpsDeTeste::base()->mei()->servico("010401", "Serviço prestado por MEI")->valor("350.00");
