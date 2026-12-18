<?php

declare(strict_types=1);

namespace Andmarruda\NfseNacional\Dominio\Transporte;

use JsonException;

/**
 * Resposta HTTP bruta. Nomes de cabeçalho em minúsculas.
 */
final readonly class Resposta
{
    /**
     * @param  array<string, string>  $cabecalhos
     */
    public function __construct(
        public int $status,
        public array $cabecalhos = [],
        public string $corpo = '',
    ) {}

    public function sucesso(): bool
    {
        return $this->status >= 200 && $this->status < 300;
    }

    public function cabecalho(string $nome): ?string
    {
        return $this->cabecalhos[strtolower($nome)] ?? null;
    }

    /**
     * Lê o corpo como JSON **independente do Content-Type**: o ADN devolve JSON como `text/plain`.
     * `null` quando o corpo não é um objeto ou lista JSON (por exemplo, HTML de um 429).
     *
     * @return array<array-key, mixed>|null
     */
    public function json(): ?array
    {
        $corpo = trim($this->corpo);
        if ($corpo === '' || ($corpo[0] !== '{' && $corpo[0] !== '[')) {
            return null;
        }

        try {
            $dados = json_decode($corpo, true, 512, JSON_THROW_ON_ERROR);
        } catch (JsonException) {
            return null;
        }

        return is_array($dados) ? $dados : null;
    }
}
