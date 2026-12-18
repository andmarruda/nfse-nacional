<?php

declare(strict_types=1);

namespace Andmarruda\NfseNacional\Dominio\Enums;

/**
 * Motivo para a não informação do NIF.
 *
 * XSD: `TSCodNaoNIF` (campo `toma.cNaoNIF`). O valor é o código oficial; o teste compara com as
 * enumerações dos metadados de todos os leiautes.
 */
enum MotivoNaoNif: string
{
    case NaoInformado = '0';
    case Dispensado = '1';
    case NaoExigido = '2';

    public function descricao(): string
    {
        return match ($this) {
            self::NaoInformado => 'Não informado na nota de origem',
            self::Dispensado => 'Dispensado do NIF',
            self::NaoExigido => 'Não exigência do NIF',
        };
    }
}
