<?php

declare(strict_types=1);

namespace Andmarruda\NfseNacional\Dominio\Enums;

/**
 * Situação do prestador perante o Simples Nacional.
 *
 * XSD: `TSOpSimpNac` (campo `prest.regTrib.opSimpNac`). O valor é o código oficial; o teste compara com as
 * enumerações dos metadados de todos os leiautes.
 */
enum OpcaoSimplesNacional: string
{
    case NaoOptante = '1';
    case Mei = '2';
    case MeEpp = '3';

    public function descricao(): string
    {
        return match ($this) {
            self::NaoOptante => 'Não optante',
            self::Mei => 'Optante, Microempreendedor Individual (MEI)',
            self::MeEpp => 'Optante, Microempresa ou Empresa de Pequeno Porte (ME/EPP)',
        };
    }
}
