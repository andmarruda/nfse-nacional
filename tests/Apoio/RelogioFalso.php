<?php

declare(strict_types=1);

namespace Andmarruda\NfseNacional\Tests\Apoio;

use Andmarruda\NfseNacional\Dominio\Contratos\Relogio;

final class RelogioFalso implements Relogio
{
    /** @var list<int> */
    public array $esperas = [];

    public function __construct(private int $agora = 1_000_000) {}

    public function agoraEmMs(): int
    {
        return $this->agora;
    }

    public function dormirMs(int $milissegundos): void
    {
        $this->esperas[] = $milissegundos;
        $this->agora += $milissegundos;
    }

    public function avancar(int $milissegundos): void
    {
        $this->agora += $milissegundos;
    }
}
