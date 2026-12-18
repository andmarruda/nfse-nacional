<?php

declare(strict_types=1);

use Andmarruda\NfseNacional\Dominio\Valores\Endereco;
use Andmarruda\NfseNacional\Tests\Apoio\DpsDeTeste;

/** Tomador no exterior (NIF) e exportação de serviço. */
return DpsDeTeste::base()->naoOptanteDoSimples()->tomadorNoExterior("Foreign Client Inc", Endereco::exterior("Main Street", "100", "Downtown", "US", "10001", "New York", "NY"), nif: "NIF-998877")->prestadoNoExterior("US")->issExportacao("US")->comercioExterior("1", "0", "220", "00", "00", "0", "0", valorDaFatura: "5000.00", numeroDaFatura: "2026001")->valor("5000.00");
