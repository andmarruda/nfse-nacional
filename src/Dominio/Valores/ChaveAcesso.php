<?php

declare(strict_types=1);

namespace Andmarruda\NfseNacional\Dominio\Valores;

use Andmarruda\NfseNacional\Dominio\Enums\FormacaoDaChave;
use Andmarruda\NfseNacional\Dominio\Erros\ErroDeValidacao;

/**
 * Chave de acesso da NFS-e: 50 caracteres `[0-9A-Z]`. É texto, nunca número: a inscrição pode ter
 * letras (CNPJ alfanumérico) e o código aleatório da formação 1.02 também.
 *
 * `de()` só valida o formato. Decompor exige saber a formação, que depende do leiaute da nota.
 * O cálculo do dígito verificador não é feito aqui (`[VERIFICAR]`, SPEC-05).
 */
final readonly class ChaveAcesso
{
    public const TAMANHO = 50;

    private function __construct(private string $chave) {}

    public static function de(string $texto): self
    {
        if (preg_match('/^[0-9A-Z]{50}$/D', $texto) !== 1) {
            $tamanho = strlen($texto);

            throw new ErroDeValidacao("Chave de acesso inválida: esperado 50 caracteres [0-9A-Z] em maiúsculas, recebi {$tamanho}.");
        }

        return new self($texto);
    }

    public static function ehValida(string $texto): bool
    {
        return preg_match('/^[0-9A-Z]{50}$/D', $texto) === 1;
    }

    public function valor(): string
    {
        return $this->chave;
    }

    public function igual(self $outra): bool
    {
        return $this->chave === $outra->chave;
    }

    public function decompor(FormacaoDaChave $formacao): ChaveDecomposta
    {
        return new ChaveDecomposta($this->chave, $formacao);
    }

    public function __toString(): string
    {
        return $this->chave;
    }
}
