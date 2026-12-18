<?php

declare(strict_types=1);

namespace Andmarruda\NfseNacional\Dominio\Valores;

use Andmarruda\NfseNacional\Dominio\Erros\ErroDeValidacao;

/**
 * Id da DPS: `DPS` + cMun(7) + tipo de inscrição(1: 1 = CPF, 2 = CNPJ) + inscrição(14, CPF com
 * zeros à esquerda) + série(5) + nDPS(15). Total de 45 caracteres. É a chave de idempotência da emissão.
 *
 * No XML, `serie` e `nDPS` vão sem zeros à esquerda; no Id, preenchidos com zeros.
 */
final readonly class IdDps
{
    private function __construct(private string $id) {}

    public static function montar(CodigoMunicipio $municipio, Inscricao $inscricao, string|int $serie, string|int $numero): self
    {
        $serie = (string) $serie;
        $numero = (string) $numero;

        if (preg_match('/^\d{1,5}$/D', $serie) !== 1) {
            throw new ErroDeValidacao("Série da DPS inválida: '{$serie}'. São de 1 a 5 dígitos.");
        }

        if (preg_match('/^[1-9]\d{0,14}$/D', $numero) !== 1) {
            throw new ErroDeValidacao("Número da DPS inválido: '{$numero}'. São de 1 a 15 dígitos, sem zeros à esquerda e maior que zero.");
        }

        return new self(
            'DPS' . $municipio->codigo() . $inscricao->tipo() . $inscricao->numero14()
            . str_pad($serie, 5, '0', STR_PAD_LEFT) . str_pad($numero, 15, '0', STR_PAD_LEFT),
        );
    }

    public static function de(string $texto): self
    {
        if (preg_match('/^DPS\d{7}(?:1\d{14}|2[0-9A-Z]{14})\d{20}$/D', $texto) !== 1) {
            throw new ErroDeValidacao("Id de DPS inválido: '{$texto}'. Esperado DPS + 42 caracteres (município, tipo 1 ou 2, inscrição de 14, série de 5, número de 15).");
        }

        if (preg_match('/^DPS\d{7}1(\d{14})/', $texto, $m) === 1 && ! str_starts_with($m[1], '000')) {
            throw new ErroDeValidacao("Id de DPS inválido: '{$texto}'. CPF (tipo 1) vai com zeros à esquerda até 14 posições.");
        }

        if (substr($texto, 30) === str_repeat('0', 15)) {
            throw new ErroDeValidacao("Id de DPS inválido: '{$texto}'. Número da DPS zerado.");
        }

        return new self($texto);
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

    public function valor(): string
    {
        return $this->id;
    }

    public function municipio(): CodigoMunicipio
    {
        return CodigoMunicipio::de(substr($this->id, 3, 7));
    }

    /** 1 = CPF, 2 = CNPJ. */
    public function tipoDeInscricao(): string
    {
        return $this->id[10];
    }

    public function inscricao14(): string
    {
        return substr($this->id, 11, 14);
    }

    public function inscricao(): Inscricao
    {
        return Inscricao::de($this->tipoDeInscricao() === '1' ? substr($this->inscricao14(), 3) : $this->inscricao14());
    }

    /** Série como vai no XML: sem zeros à esquerda (mantém "0" se for zero). */
    public function serie(): string
    {
        return (string) (int) substr($this->id, 25, 5);
    }

    /** Número como vai no XML: sem zeros à esquerda. */
    public function numero(): string
    {
        return ltrim(substr($this->id, 30, 15), '0');
    }

    public function igual(self $outro): bool
    {
        return $this->id === $outro->id;
    }

    public function __toString(): string
    {
        return $this->id;
    }
}
