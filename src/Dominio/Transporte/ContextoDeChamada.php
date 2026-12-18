<?php

declare(strict_types=1);

namespace Andmarruda\NfseNacional\Dominio\Transporte;

use Andmarruda\NfseNacional\Dominio\Emitentes\Emitente;
use Andmarruda\NfseNacional\Dominio\Enums\Ambiente;

/**
 * Com quem, onde e em que geração de endpoint uma chamada acontece: o certificado vem do
 * emitente, a URL vem do ambiente e da geração (ADR-0004, ADR-0008).
 */
final readonly class ContextoDeChamada
{
    public function __construct(
        public Emitente $emitente,
        public Ambiente $ambiente,
        public string $geracao = 'v1',
    ) {}
}
