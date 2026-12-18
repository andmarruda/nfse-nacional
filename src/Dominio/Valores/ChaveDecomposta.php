<?php

declare(strict_types=1);

namespace Andmarruda\NfseNacional\Dominio\Valores;

use Andmarruda\NfseNacional\Dominio\Enums\FormacaoDaChave;

/**
 * Partes de uma chave de acesso numa das formações. Só fatia o texto: não valida o DV.
 */
final readonly class ChaveDecomposta
{
    public function __construct(private string $chave, private FormacaoDaChave $formacao) {}

    public function formacao(): FormacaoDaChave
    {
        return $this->formacao;
    }

    public function municipio(): CodigoMunicipio
    {
        return CodigoMunicipio::de(substr($this->chave, 0, 7));
    }

    /** 1 = prefeitura, 2 = sistema nacional (ambiente gerador). */
    public function ambienteGerador(): string
    {
        return $this->chave[7];
    }

    /** 1 = CPF, 2 = CNPJ. */
    public function tipoDeInscricao(): string
    {
        return $this->chave[8];
    }

    /** 14 posições; CPF com zeros à esquerda. */
    public function inscricao14(): string
    {
        return substr($this->chave, 9, 14);
    }

    public function inscricao(): Inscricao
    {
        return Inscricao::de($this->tipoDeInscricao() === '1' ? substr($this->inscricao14(), 3) : $this->inscricao14());
    }

    /** Número da NFS-e (13 posições, com zeros à esquerda). */
    public function numero(): string
    {
        return substr($this->chave, 23, 13);
    }

    /** AAMM. */
    public function anoMes(): string
    {
        return substr($this->chave, 36, 4);
    }

    /** Série da DPS (5 posições). Só existe na formação 1.02. */
    public function serieDps(): ?string
    {
        return $this->formacao === FormacaoDaChave::V102 ? substr($this->chave, 40, 5) : null;
    }

    public function codigoAleatorio(): string
    {
        return $this->formacao === FormacaoDaChave::V102 ? substr($this->chave, 45, 4) : substr($this->chave, 40, 9);
    }

    public function dv(): string
    {
        return $this->chave[49];
    }
}
