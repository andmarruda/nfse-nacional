<?php

declare(strict_types=1);

namespace Andmarruda\NfseNacional\Dominio\Transporte;

use Andmarruda\NfseNacional\Dominio\Enums\MetodoHttp;
use Andmarruda\NfseNacional\Dominio\Operacoes\Operacao;

/**
 * Requisição HTTP sem tipos de Guzzle ou Laravel. O corpo, quando existe, é JSON já serializado.
 */
final readonly class Requisicao
{
    /**
     * @param  array<string, string>  $cabecalhos
     */
    public function __construct(
        public MetodoHttp $metodo,
        public string $url,
        public array $cabecalhos = [],
        public ?string $corpo = null,
        public ?Operacao $operacao = null,
        public string $correlacao = '',
    ) {}

    /**
     * Repetir é inofensivo? Vale a marca da operação do catálogo, senão a do método (ADR-0007).
     */
    public function seguroRepetir(): bool
    {
        return $this->operacao?->seguroRepetir() ?? $this->metodo->seguroRepetir();
    }

    public function host(): string
    {
        $host = parse_url($this->url, PHP_URL_HOST);

        return is_string($host) ? strtolower($host) : '';
    }

    public function comCorrelacao(string $correlacao): self
    {
        return new self($this->metodo, $this->url, $this->cabecalhos, $this->corpo, $this->operacao, $correlacao);
    }
}
