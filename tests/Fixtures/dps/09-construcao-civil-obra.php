<?php

declare(strict_types=1);

use Andmarruda\NfseNacional\Tests\Apoio\DpsDeTeste;

/** Construção civil (obra). */
return DpsDeTeste::base()->naoOptanteDoSimples()->servico("070201", "Execução de obra de construção civil")->obra(codigoDaObra: "OBRA-2026-77", inscricaoImobiliaria: "123.456.789")->aliquota("3.00");
