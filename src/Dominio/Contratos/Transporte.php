<?php

declare(strict_types=1);

namespace Andmarruda\NfseNacional\Dominio\Contratos;

use Andmarruda\NfseNacional\Dominio\Certificado\Certificado;
use Andmarruda\NfseNacional\Dominio\Transporte\Requisicao;
use Andmarruda\NfseNacional\Dominio\Transporte\Resposta;

interface Transporte
{
    /**
     * Devolve a resposta para 2xx e 4xx (o cliente da operação decide o que 4xx significa).
     * Lança `LimiteDeRequisicoes` (429) e `FalhaDeTransporte` (rede, timeout, 5xx).
     */
    public function enviar(Requisicao $requisicao, Certificado $certificado): Resposta;
}
