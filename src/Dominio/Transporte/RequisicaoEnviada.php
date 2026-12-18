<?php

declare(strict_types=1);

namespace Andmarruda\NfseNacional\Dominio\Transporte;

/**
 * Evento de domínio: único ponto de instrumentação do transporte (SPEC-12).
 * O corpo só vem preenchido com `nfse.http.registrar_corpo = true`.
 */
final readonly class RequisicaoEnviada
{
    public function __construct(
        public string $metodo,
        public string $url,
        public ?int $status,
        public int $duracaoMs,
        public string $correlacao,
        public ?string $erro = null,
        public ?string $corpoEnviado = null,
        public ?string $corpoRecebido = null,
    ) {}
}
