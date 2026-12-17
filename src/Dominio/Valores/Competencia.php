<?php

declare(strict_types=1);

namespace Andmarruda\NfseNacional\Dominio\Valores;

use Andmarruda\NfseNacional\Dominio\Erros\ErroDeValidacao;
use DateTimeImmutable;

/**
 * Competência: uma data (`dCompet` da DPS) ou apenas ano e mês (consulta de parâmetros municipais).
 */
final readonly class Competencia
{
    private function __construct(
        public int $ano,
        public int $mes,
        public ?int $dia,
    ) {}

    /** Data completa `AAAA-MM-DD`, usada na DPS. */
    public static function deData(string $texto): self
    {
        if (preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $texto, $m) !== 1 || ! checkdate((int) $m[2], (int) $m[3], (int) $m[1])) {
            throw new ErroDeValidacao("Competência inválida: '{$texto}'. Use AAAA-MM-DD.");
        }

        return new self((int) $m[1], (int) $m[2], (int) $m[3]);
    }

    /** Ano e mês `AAAA-MM`. */
    public static function deAnoMes(string $texto): self
    {
        if (preg_match('/^(\d{4})-(\d{2})$/', $texto, $m) !== 1 || (int) $m[2] < 1 || (int) $m[2] > 12) {
            throw new ErroDeValidacao("Competência inválida: '{$texto}'. Use AAAA-MM.");
        }

        return new self((int) $m[1], (int) $m[2], null);
    }

    public static function doDia(DateTimeImmutable $data): self
    {
        return new self((int) $data->format('Y'), (int) $data->format('n'), (int) $data->format('j'));
    }

    public function temDia(): bool
    {
        return $this->dia !== null;
    }

    /** `AAAA-MM-DD`. Sem dia, usa o primeiro dia do mês. */
    public function data(): string
    {
        return sprintf('%04d-%02d-%02d', $this->ano, $this->mes, $this->dia ?? 1);
    }

    /** `AAAA-MM`. */
    public function anoMes(): string
    {
        return sprintf('%04d-%02d', $this->ano, $this->mes);
    }

    public function igual(self $outra): bool
    {
        return $this->ano === $outra->ano && $this->mes === $outra->mes && $this->dia === $outra->dia;
    }

    public function __toString(): string
    {
        return $this->dia === null ? $this->anoMes() : $this->data();
    }
}
