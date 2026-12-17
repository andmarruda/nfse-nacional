<?php

declare(strict_types=1);

namespace Andmarruda\NfseNacional\Dominio\Erros;

/**
 * Marca o erro como repetível: repetir a mesma operação pode dar certo.
 * Quem repete é o chamador (job, fila); nunca o pacote, no caso de POST (SPEC-12).
 */
interface PodeRepetir
{
    public function seguroRepetir(): bool;
}
