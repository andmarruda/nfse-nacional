<?php

declare(strict_types=1);

namespace Andmarruda\NfseNacional\Infra\Http;

use Andmarruda\NfseNacional\Dominio\Contratos\Relogio;

final class RelogioDoSistema implements Relogio
{
    public function agoraEmMs(): int
    {
        return (int) floor(microtime(true) * 1000);
    }

    public function dormirMs(int $milissegundos): void
    {
        if ($milissegundos > 0) {
            usleep($milissegundos * 1000);
        }
    }
}
