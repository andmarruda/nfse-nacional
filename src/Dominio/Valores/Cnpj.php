<?php

declare(strict_types=1);

namespace Andmarruda\NfseNacional\Dominio\Valores;

use Andmarruda\NfseNacional\Dominio\Erros\ErroDeValidacao;

/**
 * CNPJ de 14 posições. Desde julho de 2026 aceita letras nas 12 primeiras posições (`TSCNPJ`
 * `[0-9A-Z]{14}`); as duas últimas são sempre dígitos verificadores.
 *
 * Cálculo do DV: valor de cada caractere = código ASCII − 48 (dígitos mantêm o valor, `A` vale 17);
 * pesos de 2 a 9 da direita para a esquerda, reiniciando em 2; DV = 0 se o resto da divisão por 11
 * for 0 ou 1, senão 11 − resto. Fonte: nota técnica conjunta da Receita Federal sobre o CNPJ
 * alfanumérico (2024), que preserva o módulo 11 do CNPJ numérico.
 */
final readonly class Cnpj
{
    private function __construct(private string $numero) {}

    public static function de(string $texto): self
    {
        $numero = strtoupper((string) preg_replace('/[.\/\-\s]/', '', $texto));

        if (preg_match('/^[0-9A-Z]{12}\d{2}$/', $numero) !== 1) {
            throw new ErroDeValidacao("CNPJ inválido: '{$texto}'. São 12 posições alfanuméricas e 2 dígitos verificadores.");
        }

        if (self::calcularDv(substr($numero, 0, 12)) !== substr($numero, 12, 2)) {
            throw new ErroDeValidacao("CNPJ com dígito verificador inválido: '{$texto}'.");
        }

        if (preg_match('/^(\d)\1{13}$/', $numero) === 1) {
            throw new ErroDeValidacao("CNPJ inválido (dígitos repetidos): '{$texto}'.");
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

    /**
     * Calcula os dois dígitos verificadores das 12 primeiras posições.
     */
    public static function calcularDv(string $base12): string
    {
        $dv1 = self::digito($base12);

        return $dv1 . self::digito($base12 . $dv1);
    }

    public function numero(): string
    {
        return $this->numero;
    }

    /** As 8 primeiras posições: identificam a empresa (matriz e filiais). */
    public function raiz(): string
    {
        return substr($this->numero, 0, 8);
    }

    public function ehAlfanumerico(): bool
    {
        return preg_match('/[A-Z]/', substr($this->numero, 0, 12)) === 1;
    }

    public function mesmaRaiz(self $outro): bool
    {
        return $this->raiz() === $outro->raiz();
    }

    public function formatado(): string
    {
        return substr($this->numero, 0, 2) . '.' . substr($this->numero, 2, 3) . '.' . substr($this->numero, 5, 3)
            . '/' . substr($this->numero, 8, 4) . '-' . substr($this->numero, 12, 2);
    }

    public function igual(self $outro): bool
    {
        return $this->numero === $outro->numero;
    }

    public function __toString(): string
    {
        return $this->numero;
    }

    private static function digito(string $base): string
    {
        $soma = 0;
        $peso = 2;
        for ($i = strlen($base) - 1; $i >= 0; $i--) {
            $soma += (ord($base[$i]) - 48) * $peso;
            $peso = $peso === 9 ? 2 : $peso + 1;
        }
        $resto = $soma % 11;

        return (string) ($resto < 2 ? 0 : 11 - $resto);
    }
}
