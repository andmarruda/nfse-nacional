<?php

declare(strict_types=1);

namespace Andmarruda\NfseNacional\Dominio\Enums;

/**
 * Emitente da DPS.
 *
 * XSD: `TSEmitenteDPS` (campo `tpEmit`). O valor é o código oficial; o teste compara com as
 * enumerações dos metadados de todos os leiautes.
 */
enum TipoEmitente: string
{
    case Prestador = '1';
    case Tomador = '2';
    case Intermediario = '3';

    public function descricao(): string
    {
        return match ($this) {
            self::Prestador => 'Prestador',
            self::Tomador => 'Tomador',
            self::Intermediario => 'Intermediário',
        };
    }
}
