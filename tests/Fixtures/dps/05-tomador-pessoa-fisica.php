<?php

declare(strict_types=1);

use Andmarruda\NfseNacional\Dominio\Valores\Endereco;
use Andmarruda\NfseNacional\Tests\Apoio\DpsDeTeste;

/** Tomador pessoa física. */
return DpsDeTeste::base()->tomador(cpf: "529.982.247-25", nome: "Maria da Silva", email: "maria@exemplo.com", endereco: Endereco::nacional("Rua das Flores", "100", "Jardim", "3550308", "01310-100", "Apto 12"));
