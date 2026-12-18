<?php

declare(strict_types=1);

namespace Andmarruda\NfseNacional\Infra\Http;

use Andmarruda\NfseNacional\Dominio\Contratos\Despachante;

final class DespachanteNulo implements Despachante
{
    public function despachar(object $evento): void {}
}
