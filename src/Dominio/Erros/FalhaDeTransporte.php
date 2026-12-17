<?php

declare(strict_types=1);

namespace Andmarruda\NfseNacional\Dominio\Erros;

use Throwable;

/**
 * Rede, timeout ou 5xx. `seguroRepetir` diz se repetir a mesma operação é inofensivo.
 */
class FalhaDeTransporte extends NfseException implements PodeRepetir
{
    /**
     * @param  array<string, scalar|null>  $contexto
     */
    public function __construct(
        string $message = '',
        private readonly bool $repetivel = false,
        public readonly ?int $status = null,
        array $contexto = [],
        ?string $correlacao = null,
        ?Throwable $previous = null,
    ) {
        parent::__construct($message, $contexto, $correlacao, $previous);
    }

    public function seguroRepetir(): bool
    {
        return $this->repetivel;
    }
}
