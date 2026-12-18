<?php

declare(strict_types=1);

namespace Andmarruda\NfseNacional\Dominio\Valores;

use Andmarruda\NfseNacional\Dominio\Erros\ErroDeValidacao;

/**
 * NSU (número sequencial único) do ADN: inteiro maior ou igual a zero.
 */
final readonly class Nsu
{
    private function __construct(private int $valor) {}

    public static function de(int|string $valor): self
    {
        if (is_int($valor)) {
            if ($valor < 0) {
                throw new ErroDeValidacao("NSU inválido: {$valor}. Deve ser maior ou igual a zero.");
            }

            return new self($valor);
        }

        if (preg_match('/^\d{1,18}$/D', $valor) !== 1) {
            throw new ErroDeValidacao("NSU inválido: '{$valor}'. Somente dígitos, até 18.");
        }

        return new self((int) $valor);
    }

    public static function inicial(): self
    {
        return new self(0);
    }

    public function valor(): int
    {
        return $this->valor;
    }

    public function proximo(): self
    {
        return new self($this->valor + 1);
    }

    public function ehMaiorQue(self $outro): bool
    {
        return $this->valor > $outro->valor;
    }

    public function igual(self $outro): bool
    {
        return $this->valor === $outro->valor;
    }

    public function __toString(): string
    {
        return (string) $this->valor;
    }
}
