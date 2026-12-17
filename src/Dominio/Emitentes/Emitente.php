<?php

declare(strict_types=1);

namespace Andmarruda\NfseNacional\Dominio\Emitentes;

use Andmarruda\NfseNacional\Dominio\Certificado\Certificado;
use Andmarruda\NfseNacional\Dominio\Valores\CodigoMunicipio;
use Andmarruda\NfseNacional\Dominio\Valores\Inscricao;

/**
 * Quem emite: um nome para referência, o certificado, o município do prestador e os padrões
 * da DPS (série, regime do Simples Nacional...). Vários emitentes convivem na mesma aplicação (ADR-0008).
 */
final readonly class Emitente
{
    /**
     * @param  array<string, scalar|null>  $padroes
     */
    public function __construct(
        public string $nome,
        public Certificado $certificado,
        public ?CodigoMunicipio $municipio = null,
        public array $padroes = [],
    ) {}

    /** CNPJ ou CPF do prestador: o titular do certificado. */
    public function inscricao(): Inscricao
    {
        return $this->certificado->exigirTitular();
    }

    public function padrao(string $chave): mixed
    {
        return $this->padroes[$chave] ?? null;
    }
}
