<?php

declare(strict_types=1);

namespace Andmarruda\NfseNacional\Infra\Http;

use Andmarruda\NfseNacional\Dominio\Contratos\ArmazenamentoDeTaxa;

/**
 * Vale só dentro do processo. A camada Laravel oferece a versão em cache, válida entre processos.
 */
final class ArmazenamentoDeTaxaEmMemoria implements ArmazenamentoDeTaxa
{
    /** @var array<string, int> */
    private array $proximaVaga = [];

    public function reservar(string $chave, int $intervaloMs, int $agoraMs): int
    {
        $vaga = max($agoraMs, $this->proximaVaga[$chave] ?? 0);
        $this->proximaVaga[$chave] = $vaga + $intervaloMs;

        return $vaga - $agoraMs;
    }
}
