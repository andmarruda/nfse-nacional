<?php

declare(strict_types=1);

namespace Andmarruda\NfseNacional\Dominio\Contratos;

/**
 * Tempo como dependência: permite testar limite de taxa e nova tentativa sem `sleep`.
 */
interface Relogio
{
    public function agoraEmMs(): int;

    public function dormirMs(int $milissegundos): void;
}
