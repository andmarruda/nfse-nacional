<?php

declare(strict_types=1);

namespace Andmarruda\NfseNacional\Dominio\Contratos;

use Andmarruda\NfseNacional\Dominio\Assinatura\ResultadoDaVerificacao;
use Andmarruda\NfseNacional\Dominio\Certificado\Certificado;

interface Assinador
{
    /**
     * Assina o elemento cujo atributo `Id` é `$idDoElemento` (XMLDSIG enveloped) e devolve o XML
     * com `<Signature>` inserida logo após esse elemento, sem prefixo de namespace.
     */
    public function assinar(string $xml, string $idDoElemento, Certificado $certificado): string;

    public function verificar(string $xml): ResultadoDaVerificacao;
}
