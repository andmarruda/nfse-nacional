<?php

declare(strict_types=1);

namespace Andmarruda\NfseNacional\Infra\Http;

use Andmarruda\NfseNacional\Dominio\Certificado\Certificado;
use Andmarruda\NfseNacional\Dominio\Contratos\ArmazenamentoDeTaxa;
use Andmarruda\NfseNacional\Dominio\Contratos\Relogio;
use Andmarruda\NfseNacional\Dominio\Contratos\Transporte;
use Andmarruda\NfseNacional\Dominio\Transporte\Requisicao;
use Andmarruda\NfseNacional\Dominio\Transporte\Resposta;

/**
 * Intervalo mínimo entre requisições por host (A-04: o ADN devolve 429 em chamadas seguidas).
 * Previne o 429 em vez de repetir depois dele.
 */
final class ComLimiteDeTaxa implements Transporte
{
    /**
     * @param  array<string, int>  $intervalosMs  chave = início do nome do host seguido de ponto
     *                                            (`adn` vale para `adn.nfse.gov.br`), valor em ms
     */
    public function __construct(
        private readonly Transporte $interno,
        private readonly ArmazenamentoDeTaxa $armazenamento,
        private readonly Relogio $relogio,
        private readonly array $intervalosMs,
    ) {}

    public function enviar(Requisicao $requisicao, Certificado $certificado): Resposta
    {
        $host = $requisicao->host();
        $intervalo = $this->intervaloDoHost($host);

        if ($intervalo > 0) {
            $espera = $this->armazenamento->reservar($host, $intervalo, $this->relogio->agoraEmMs());
            $this->relogio->dormirMs($espera);
        }

        return $this->interno->enviar($requisicao, $certificado);
    }

    private function intervaloDoHost(string $host): int
    {
        foreach ($this->intervalosMs as $prefixo => $intervalo) {
            if ($host === $prefixo || str_starts_with($host, $prefixo . '.')) {
                return max(0, $intervalo);
            }
        }

        return 0;
    }
}
