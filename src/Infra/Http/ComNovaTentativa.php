<?php

declare(strict_types=1);

namespace Andmarruda\NfseNacional\Infra\Http;

use Andmarruda\NfseNacional\Dominio\Certificado\Certificado;
use Andmarruda\NfseNacional\Dominio\Contratos\Relogio;
use Andmarruda\NfseNacional\Dominio\Contratos\Transporte;
use Andmarruda\NfseNacional\Dominio\Erros\FalhaDeTransporte;
use Andmarruda\NfseNacional\Dominio\Transporte\Requisicao;
use Andmarruda\NfseNacional\Dominio\Transporte\Resposta;

/**
 * Repete só o que é seguro repetir (SPEC-12): GET/HEAD com erro de conexão ou 502/503/504.
 * `POST` nunca é repetido aqui (ADR-0007). 429 não é repetido: o limitador previne e o job repete depois.
 */
final class ComNovaTentativa implements Transporte
{
    /**
     * @param  int  $tentativas  total de tentativas, contando a primeira (1 = sem repetição)
     */
    public function __construct(
        private readonly Transporte $interno,
        private readonly Relogio $relogio,
        private readonly int $tentativas = 2,
        private readonly int $esperaInicialMs = 500,
    ) {}

    public function enviar(Requisicao $requisicao, Certificado $certificado): Resposta
    {
        $maximo = $requisicao->seguroRepetir() ? max(1, $this->tentativas) : 1;

        for ($tentativa = 1; ; $tentativa++) {
            try {
                return $this->interno->enviar($requisicao, $certificado);
            } catch (FalhaDeTransporte $falha) {
                if ($tentativa >= $maximo || ! $falha->seguroRepetir()) {
                    throw $falha;
                }

                $this->relogio->dormirMs($this->esperaInicialMs * (2 ** ($tentativa - 1)));
            }
        }
    }
}
