<?php

declare(strict_types=1);

namespace Andmarruda\NfseNacional\Dominio\Contratos;

interface ArmazenamentoDeTaxa
{
    /**
     * Reserva a próxima vaga para `$chave` (um host) respeitando o intervalo mínimo e devolve
     * quantos milissegundos o chamador deve esperar antes de enviar (0 = pode enviar já).
     * Valendo entre processos quando a implementação compartilha estado (cache).
     */
    public function reservar(string $chave, int $intervaloMs, int $agoraMs): int;
}
