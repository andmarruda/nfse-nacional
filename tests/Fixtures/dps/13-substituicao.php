<?php

declare(strict_types=1);

use Andmarruda\NfseNacional\Dominio\Enums\MotivoSubstituicao;
use Andmarruda\NfseNacional\Tests\Apoio\DpsDeTeste;

/** Substituição de NFS-e. */
return DpsDeTeste::base()->substitui("3550308" . "2" . "2" . "11222333000181" . "0000000000123" . "2612" . "00900" . "A1B2" . "7", MotivoSubstituicao::Outros, "Correção do valor do serviço");
