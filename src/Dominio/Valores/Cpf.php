<?php

declare(strict_types=1);

namespace Andmarruda\NfseNacional\Dominio\Valores;

use Andmarruda\NfseNacional\Dominio\Erros\ErroDeValidacao;

/**
 * CPF: 11 dígitos com dígitos verificadores (`TSCPF`).
 */
final readonly class Cpf
{
    private function __construct(private string $numero) {}

    public static function de(string $texto): self
    {
        $numero = (string) preg_replace('/[.\-\s]/', '', $texto);

        if (preg_match('/^\d{11}$/', $numero) !== 1 || ! self::dvValido($numero)) {
            throw new ErroDeValidacao("CPF inválido: '{$texto}'.");
        }

        return new self($numero);
    }

    public static function ehValido(string $texto): bool
    {
        try {
            self::de($texto);

            return true;
        } catch (ErroDeValidacao) {
            return false;
        }
    }

    public function numero(): string
    {
        return $this->numero;
    }

    public function formatado(): string
    {
        return substr($this->numero, 0, 3) . '.' . substr($this->numero, 3, 3) . '.' . substr($this->numero, 6, 3) . '-' . substr($this->numero, 9, 2);
    }

    public function igual(self $outro): bool
    {
        return $this->numero === $outro->numero;
    }

    public function __toString(): string
    {
        return $this->numero;
    }

    private static function dvValido(string $numero): bool
    {
        if (count(array_unique(str_split($numero))) === 1) {
            return false;
        }

        foreach ([9, 10] as $tamanho) {
            $soma = 0;
            for ($i = 0; $i < $tamanho; $i++) {
                $soma += (int) $numero[$i] * ($tamanho + 1 - $i);
            }
            $dv = ($soma * 10) % 11 % 10;
            if ($dv !== (int) $numero[$tamanho]) {
                return false;
            }
        }

        return true;
    }
}
