<?php

declare(strict_types=1);

namespace Andmarruda\NfseNacional\Dominio\Valores;

use Andmarruda\NfseNacional\Dominio\Erros\ErroDeValidacao;
use Brick\Math\BigDecimal;
use Brick\Math\RoundingMode;

/**
 * Valor monetário em reais, guardado como texto decimal com duas casas (ADR-0005, ADR-0012).
 * Nunca `float`. Cabe em `TSDec15V2`: até 15 dígitos inteiros e 2 decimais.
 */
final readonly class Dinheiro
{
    private function __construct(private string $valor) {}

    /**
     * @param  string  $texto  decimal com ponto, ex.: "1500", "1500.5", "1500.00". Mais de duas casas
     *                         são arredondadas conforme `$arredondamento` (meio para cima por padrão).
     */
    public static function de(string $texto, RoundingMode $arredondamento = RoundingMode::HalfUp): self
    {
        if (preg_match('/^-?\d+(\.\d+)?$/', $texto) !== 1) {
            throw new ErroDeValidacao("Valor monetário inválido: '{$texto}'. Use texto decimal com ponto, ex.: '1500.00'.");
        }

        return self::deDecimal(BigDecimal::of($texto)->toScale(2, $arredondamento));
    }

    public static function deCentavos(int $centavos): self
    {
        return self::deDecimal(BigDecimal::ofUnscaledValue($centavos, 2));
    }

    public static function zero(): self
    {
        return new self('0.00');
    }

    public function mais(self $outro): self
    {
        return self::deDecimal($this->decimal()->plus($outro->decimal()));
    }

    public function menos(self $outro): self
    {
        return self::deDecimal($this->decimal()->minus($outro->decimal()));
    }

    /**
     * Aplica uma alíquota (percentual): `1000.00` × `5.00%` = `50.00`. Arredonda o resultado.
     */
    public function vezes(Aliquota $aliquota, RoundingMode $arredondamento = RoundingMode::HalfUp): self
    {
        $resultado = $this->decimal()
            ->multipliedBy($aliquota->decimal())
            ->dividedBy(100, 2, $arredondamento);

        return self::deDecimal($resultado);
    }

    public function comparar(self $outro): int
    {
        return $this->decimal()->compareTo($outro->decimal());
    }

    public function igual(self $outro): bool
    {
        return $this->comparar($outro) === 0;
    }

    public function ehZero(): bool
    {
        return $this->decimal()->isZero();
    }

    public function ehNegativo(): bool
    {
        return $this->decimal()->isNegative();
    }

    public function centavos(): int
    {
        return $this->decimal()->getUnscaledValue()->toInt();
    }

    /**
     * Texto com o número de casas pedido (2 por padrão, que é o do XML).
     *
     * @param  int<0, 6>  $casas
     */
    public function formatar(int $casas = 2): string
    {
        return $this->decimal()->toScale($casas, RoundingMode::HalfUp)->__toString();
    }

    public function __toString(): string
    {
        return $this->valor;
    }

    private function decimal(): BigDecimal
    {
        return BigDecimal::of($this->valor);
    }

    private static function deDecimal(BigDecimal $decimal): self
    {
        $decimal = $decimal->toScale(2, RoundingMode::HalfUp);

        if ($decimal->abs()->isGreaterThanOrEqualTo('1000000000000000')) {
            throw new ErroDeValidacao('Valor monetário excede 15 dígitos inteiros.');
        }

        return new self((string) $decimal);
    }
}
