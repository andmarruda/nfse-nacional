<?php

declare(strict_types=1);

namespace Andmarruda\NfseNacional\Dominio\Enums;

/**
 * Operação de uso ou consumo pessoal (art. 57).
 *
 * XSD: `TSRTCIndFinal` (campo `IBSCBS.indFinal`). O valor é o código oficial; o teste compara com as
 * enumerações dos metadados de todos os leiautes.
 */
enum IndicadorDeConsumoPessoal: string
{
    case Nao = '0';
    case Sim = '1';

    public function descricao(): string
    {
        return match ($this) {
            self::Nao => 'Não',
            self::Sim => 'Sim',
        };
    }
}
