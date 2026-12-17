<?php

declare(strict_types=1);

namespace Andmarruda\NfseNacional\Dominio\Valores;

use Andmarruda\NfseNacional\Dominio\Erros\ErroDeValidacao;

/**
 * CPF ou CNPJ de uma parte, com o código de tipo usado nos identificadores (1 = CPF, 2 = CNPJ)
 * e a forma de 14 posições (CPF com zeros à esquerda).
 */
final readonly class Inscricao
{
    private function __construct(
        private Cpf|Cnpj $documento,
    ) {}

    public static function de(string $texto): self
    {
        $limpo = (string) preg_replace('/[.\/\-\s]/', '', $texto);

        return match (strlen($limpo)) {
            11 => new self(Cpf::de($limpo)),
            14 => new self(Cnpj::de($limpo)),
            default => throw new ErroDeValidacao("Inscrição inválida: '{$texto}'. Informe um CPF (11) ou CNPJ (14)."),
        };
    }

    public static function doCpf(Cpf $cpf): self
    {
        return new self($cpf);
    }

    public static function doCnpj(Cnpj $cnpj): self
    {
        return new self($cnpj);
    }

    public function ehCpf(): bool
    {
        return $this->documento instanceof Cpf;
    }

    public function ehCnpj(): bool
    {
        return $this->documento instanceof Cnpj;
    }

    /** 1 para CPF, 2 para CNPJ. */
    public function tipo(): int
    {
        return $this->ehCpf() ? 1 : 2;
    }

    /** 14 posições: CNPJ como é; CPF com zeros à esquerda. */
    public function numero14(): string
    {
        return str_pad($this->documento->numero(), 14, '0', STR_PAD_LEFT);
    }

    public function documento(): Cpf|Cnpj
    {
        return $this->documento;
    }

    public function igual(self $outra): bool
    {
        return $this->tipo() === $outra->tipo() && $this->numero14() === $outra->numero14();
    }

    public function __toString(): string
    {
        return $this->documento->numero();
    }
}
