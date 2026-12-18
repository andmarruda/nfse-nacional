<?php

declare(strict_types=1);

namespace Andmarruda\NfseNacional\Dominio\Sefin;

use Andmarruda\NfseNacional\Dominio\Enums\Ambiente;
use Andmarruda\NfseNacional\Dominio\Erros\Apontamento;
use Andmarruda\NfseNacional\Dominio\Valores\ChaveAcesso;
use Andmarruda\NfseNacional\Dominio\Valores\IdDps;
use DateTimeImmutable;

/**
 * Sucesso de `POST /nfse` (e de `POST /decisao-judicial/nfse`): a nota autorizada e o que a
 * Sefin disse sobre o processamento. `xmlNfse` já vem descompactado.
 */
final readonly class RespostaDeEmissao
{
    /**
     * @param  list<Apontamento>  $alertas  avisos que acompanham uma nota autorizada
     */
    public function __construct(
        public IdDps $idDps,
        public ChaveAcesso $chave,
        public string $xmlNfse,
        public array $alertas,
        public Ambiente $ambiente,
        public string $versaoDoAplicativo,
        public DateTimeImmutable $processadoEm,
    ) {}
}
