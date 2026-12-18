<?php

declare(strict_types=1);

namespace Andmarruda\NfseNacional\Dominio\Enums;

/**
 * Tipo de retenção do ISSQN.
 *
 * XSD: `TSTipoRetISSQN` (campo `valores.trib.tribMun.tpRetISSQN`). O valor é o código oficial; o teste compara com as
 * enumerações dos metadados de todos os leiautes.
 */
enum TipoRetencaoIssqn: string
{
    case NaoRetido = '1';
    case RetidoPeloTomador = '2';
    case RetidoPeloIntermediario = '3';

    public function descricao(): string
    {
        return match ($this) {
            self::NaoRetido => 'Não retido',
            self::RetidoPeloTomador => 'Retido pelo tomador',
            self::RetidoPeloIntermediario => 'Retido pelo intermediário',
        };
    }
}
