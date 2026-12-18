<?php

declare(strict_types=1);

namespace Andmarruda\NfseNacional\Dominio\Sefin;

use Andmarruda\NfseNacional\Dominio\Valores\ChaveAcesso;

/**
 * `GET /dps/{id}`. `gerada` diz se existe NFS-e para o Id; `chave` só vem para quem é parte da
 * nota (A-34). Gerada com chave nula é um resultado válido, não um erro.
 */
final readonly class ResultadoConsultaDps
{
    public function __construct(
        public bool $gerada,
        public ?ChaveAcesso $chave = null,
    ) {}
}
