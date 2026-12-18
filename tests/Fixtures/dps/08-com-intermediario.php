<?php

declare(strict_types=1);

use Andmarruda\NfseNacional\Dominio\Enums\TipoRetencaoIssqn;
use Andmarruda\NfseNacional\Tests\Apoio\DpsDeTeste;

/** Com intermediário. */
return DpsDeTeste::base()->naoOptanteDoSimples()->intermediario(cnpj: "11.222.333/0001-81", nome: "Intermediária Serviços Ltda", inscricaoMunicipal: "12345")->issRetido(TipoRetencaoIssqn::RetidoPeloIntermediario)->aliquota("3.00");
