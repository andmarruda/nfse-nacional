<?php

declare(strict_types=1);

namespace Andmarruda\NfseNacional\Dominio\Valores;

use Andmarruda\NfseNacional\Dominio\Erros\ErroDeValidacao;

/**
 * Código IBGE de município: 7 dígitos (`TSCodMunIBGE`).
 */
final readonly class CodigoMunicipio
{
    private function __construct(private string $codigo) {}

    public static function de(string|int $codigo): self
    {
        $texto = (string) $codigo;

        if (preg_match('/^\d{7}$/', $texto) !== 1) {
            throw new ErroDeValidacao("Código de município inválido: '{$texto}'. São 7 dígitos IBGE.");
        }

        return new self($texto);
    }

    public function codigo(): string
    {
        return $this->codigo;
    }

    /** Código IBGE da unidade da federação (2 primeiros dígitos). */
    public function uf(): string
    {
        return substr($this->codigo, 0, 2);
    }

    /** Confere o dígito verificador do código IBGE (pesos 1 e 2 alternados, módulo 10). */
    public function dvConfere(): bool
    {
        $soma = 0;
        for ($i = 0; $i < 6; $i++) {
            $produto = (int) $this->codigo[$i] * ($i % 2 === 0 ? 1 : 2);
            $soma += intdiv($produto, 10) + $produto % 10;
        }

        return (10 - $soma % 10) % 10 === (int) $this->codigo[6];
    }

    public function igual(self $outro): bool
    {
        return $this->codigo === $outro->codigo;
    }

    public function __toString(): string
    {
        return $this->codigo;
    }
}
