<?php

declare(strict_types=1);

namespace Andmarruda\NfseNacional\Dominio\Enums;

/**
 * Tipo de ente governamental (administração pública direta, autarquias e fundações).
 *
 * XSD: `TSRTCTpEnteGov` (campo `IBSCBS.tpEnteGov`). O valor é o código oficial; o teste compara com as
 * enumerações dos metadados de todos os leiautes.
 */
enum TipoDeEnteGovernamental: string
{
    case Uniao = '1';
    case Estado = '2';
    case DistritoFederal = '3';
    case Municipio = '4';

    public function descricao(): string
    {
        return match ($this) {
            self::Uniao => 'União',
            self::Estado => 'Estado',
            self::DistritoFederal => 'Distrito Federal',
            self::Municipio => 'Município',
        };
    }
}
