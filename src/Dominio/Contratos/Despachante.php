<?php

declare(strict_types=1);

namespace Andmarruda\NfseNacional\Dominio\Contratos;

interface Despachante
{
    public function despachar(object $evento): void;
}
