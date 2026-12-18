<?php

declare(strict_types=1);

namespace Andmarruda\NfseNacional\Dominio\Valores;

use Andmarruda\NfseNacional\Dominio\Erros\ErroDeValidacao;

/**
 * Id da NFS-e: `NFS` + chave de acesso (53 caracteres), o `Id` de `infNFSe`.
 */
final readonly class IdNfse
{
    private function __construct(private ChaveAcesso $chave) {}

    public static function da(ChaveAcesso $chave): self
    {
        return new self($chave);
    }

    public static function de(string $texto): self
    {
        if (! str_starts_with($texto, 'NFS') || strlen($texto) !== 53) {
            throw new ErroDeValidacao("Id de NFS-e inválido: '{$texto}'. Esperado NFS + chave de 50 caracteres.");
        }

        return new self(ChaveAcesso::de(substr($texto, 3)));
    }

    public function chave(): ChaveAcesso
    {
        return $this->chave;
    }

    public function valor(): string
    {
        return 'NFS' . $this->chave->valor();
    }

    public function __toString(): string
    {
        return $this->valor();
    }
}
