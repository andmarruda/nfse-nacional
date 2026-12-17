<?php

declare(strict_types=1);

namespace Andmarruda\NfseNacional\Dominio\Erros;

/**
 * Um item de rejeição devolvido pelo fisco: código (ex.: E0625), descrição e complemento.
 */
final readonly class Apontamento
{
    public function __construct(
        public string $codigo,
        public string $descricao,
        public ?string $complemento = null,
    ) {}

    public function __toString(): string
    {
        $texto = $this->codigo . ': ' . $this->descricao;

        return $this->complemento === null || $this->complemento === ''
            ? $texto
            : $texto . ' (' . $this->complemento . ')';
    }
}
