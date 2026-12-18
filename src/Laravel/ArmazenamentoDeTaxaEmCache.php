<?php

declare(strict_types=1);

namespace Andmarruda\NfseNacional\Laravel;

use Andmarruda\NfseNacional\Dominio\Contratos\ArmazenamentoDeTaxa;
use Illuminate\Contracts\Cache\LockProvider;
use Illuminate\Contracts\Cache\Repository;

/**
 * Limite de taxa compartilhado entre processos pelo cache do Laravel (A-04).
 * Usa trava atômica quando o driver oferece; sem ela, o intervalo vale por melhor esforço.
 */
final class ArmazenamentoDeTaxaEmCache implements ArmazenamentoDeTaxa
{
    private const PREFIXO = 'nfse:taxa:';

    public function __construct(private readonly Repository $cache) {}

    public function reservar(string $chave, int $intervaloMs, int $agoraMs): int
    {
        $store = $this->cache->getStore();

        if ($store instanceof LockProvider) {
            $espera = $store->lock(self::PREFIXO . 'trava:' . $chave, 5)->block(5, fn(): int => $this->tomarVaga($chave, $intervaloMs, $agoraMs));

            return is_int($espera) ? $espera : 0;
        }

        return $this->tomarVaga($chave, $intervaloMs, $agoraMs);
    }

    private function tomarVaga(string $chave, int $intervaloMs, int $agoraMs): int
    {
        $anterior = $this->cache->get(self::PREFIXO . $chave);
        $vaga = max($agoraMs, is_int($anterior) ? $anterior : 0);
        $this->cache->put(self::PREFIXO . $chave, $vaga + $intervaloMs, 3600);

        return $vaga - $agoraMs;
    }
}
