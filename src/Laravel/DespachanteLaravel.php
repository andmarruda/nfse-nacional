<?php

declare(strict_types=1);

namespace Andmarruda\NfseNacional\Laravel;

use Andmarruda\NfseNacional\Dominio\Contratos\Despachante;
use Illuminate\Contracts\Events\Dispatcher;

final class DespachanteLaravel implements Despachante
{
    public function __construct(private readonly Dispatcher $eventos) {}

    public function despachar(object $evento): void
    {
        $this->eventos->dispatch($evento);
    }
}
