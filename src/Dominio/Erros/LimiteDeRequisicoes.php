<?php

declare(strict_types=1);

namespace Andmarruda\NfseNacional\Dominio\Erros;

use Throwable;

/**
 * 429: o governo limitou a taxa. Traz o tempo de espera sugerido, quando informado.
 */
class LimiteDeRequisicoes extends NfseException implements PodeRepetir
{
    /**
     * @param  array<string, scalar|null>  $contexto
     */
    public function __construct(
        string $message = '',
        public readonly ?int $retryAfter = null,
        array $contexto = [],
        ?string $correlacao = null,
        ?Throwable $previous = null,
    ) {
        parent::__construct($message, $contexto, $correlacao, $previous);
    }

    public function seguroRepetir(): bool
    {
        return true;
    }
}
