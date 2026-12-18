<?php

declare(strict_types=1);

use Andmarruda\NfseNacional\IbsCbs;
use Andmarruda\NfseNacional\Tests\Apoio\DpsDeTeste;

/** Locação de imóvel (IBS/CBS). */
return DpsDeTeste::base()->naoOptanteDoSimples()->servico("030501", "Locação de imóvel não residencial")->ibsCbs(fn(IbsCbs $g): IbsCbs => $g->indicadorDeOperacao("100301")->imovel("3550308")->locacao("100.00", "3000.00", "100.00", "50.00", "2026-12-05")->unidadeImobiliaria(0, inscricaoImobiliaria: "999.888", cib: "ABC12345")->situacaoTributaria("000", "000001"))->valor("3000.00");
