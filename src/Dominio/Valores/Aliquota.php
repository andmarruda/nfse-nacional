<?php

declare(strict_types=1);

namespace Andmarruda\NfseNacional\Dominio\Valores;

use Andmarruda\NfseNacional\Dominio\Erros\ErroDeValidacao;
use Brick\Math\BigDecimal;
use Brick\Math\RoundingMode;

/**
 * Alíquota em percentual com duas casas (`TSDec1V2`, `TSDec2V2`, `TSDec3V2`): `5.00` é 5%.
 */
final readonly class Aliquota
{
    private function __construct(private string $percentual) {}

    public static function de(string $texto, RoundingMode $arredondamento = RoundingMode::HalfUp): self
    {
        if (preg_match('/^\d+(\.\d+)?$/', $texto) !== 1) {
            throw new ErroDeValidacao("Alíquota inválida: '{$texto}'. Use texto decimal com ponto, ex.: '5.00'.");
        }

        $decimal = BigDecimal::of($texto)->toScale(2, $arredondamento);

        if ($decimal->isGreaterThan(100)) {
            throw new ErroDeValidacao("Alíquota acima de 100%: '{$texto}'.");
        }

        return new self((string) $decimal);
    }

    public function comparar(self $outra): int
    {
        return $this->decimal()->compareTo($outra->decimal());
    }

    public function igual(self $outra): bool
    {
        return $this->comparar($outra) === 0;
    }

    public function ehZero(): bool
    {
        return $this->decimal()->isZero();
    }

    /**
     * @param  int<0, 6>  $casas
     */
    public function formatar(int $casas = 2): string
    {
        return $this->decimal()->toScale($casas, RoundingMode::HalfUp)->__toString();
    }

    public function __toString(): string
    {
        return $this->percentual;
    }

    /** @internal usado por Dinheiro::vezes */
    public function decimal(): BigDecimal
    {
        return BigDecimal::of($this->percentual);
    }
}
