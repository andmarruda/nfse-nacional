<?php

declare(strict_types=1);

namespace Andmarruda\NfseNacional\Dominio\Assinatura;

/**
 * Resultado de `Assinador::verificar()`. Confere a integridade (digest e assinatura contra o
 * certificado do próprio `KeyInfo`). Não valida a cadeia ICP-Brasil nem revogação.
 */
final readonly class ResultadoDaVerificacao
{
    /**
     * @param  list<string>  $idsAssinados  valores de `Id` referenciados pelas assinaturas
     */
    public function __construct(
        public bool $valida,
        public ?string $motivo = null,
        public array $idsAssinados = [],
        public ?string $certificadoPem = null,
    ) {}

    /**
     * @param  list<string>  $idsAssinados
     */
    public static function valida(array $idsAssinados, ?string $certificadoPem): self
    {
        return new self(true, null, $idsAssinados, $certificadoPem);
    }

    public static function invalida(string $motivo): self
    {
        return new self(false, $motivo);
    }
}
