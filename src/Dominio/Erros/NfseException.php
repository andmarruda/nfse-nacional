<?php

declare(strict_types=1);

namespace Andmarruda\NfseNacional\Dominio\Erros;

use RuntimeException;
use Throwable;

/**
 * Toda exceção do pacote herda desta. Carrega um Id de correlação para ligar log, exceção e requisição.
 */
abstract class NfseException extends RuntimeException
{
    private readonly string $correlacao;

    /**
     * @param  array<string, scalar|null>  $contexto  dados não sensíveis (nunca senha, chave privada ou PFX)
     */
    public function __construct(
        string $message = '',
        private readonly array $contexto = [],
        ?string $correlacao = null,
        ?Throwable $previous = null,
    ) {
        parent::__construct($message, 0, $previous);
        $this->correlacao = $correlacao ?? bin2hex(random_bytes(8));
    }

    public function correlacao(): string
    {
        return $this->correlacao;
    }

    /**
     * @return array<string, scalar|null>
     */
    public function contexto(): array
    {
        return ['correlacao' => $this->correlacao] + $this->contexto;
    }
}
