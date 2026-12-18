<?php

declare(strict_types=1);

namespace Andmarruda\NfseNacional\Dominio\Enums;

/**
 * A respeito do destinatário dos serviços (IBS/CBS).
 *
 * XSD: `TSRTCIndDest` (campo `indDest`). O valor é o código oficial; o teste compara com as
 * enumerações dos metadados de todos os leiautes.
 */
enum IndicadorDeDestinatario: string
{
    case ProprioTomador = '0';
    case OutroDestinatario = '1';

    public function descricao(): string
    {
        return match ($this) {
            self::ProprioTomador => 'O destinatário é o próprio tomador/adquirente',
            self::OutroDestinatario => 'O destinatário não é o próprio adquirente (tomador = adquirente ≠ destinatário)',
        };
    }
}
