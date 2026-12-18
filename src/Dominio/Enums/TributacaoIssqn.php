<?php

declare(strict_types=1);

namespace Andmarruda\NfseNacional\Dominio\Enums;

/**
 * Tributação do ISSQN sobre o serviço prestado.
 *
 * XSD: `TSTribISSQN` (campo `valores.trib.tribMun.tribISSQN`). O valor é o código oficial; o teste compara com as
 * enumerações dos metadados de todos os leiautes.
 */
enum TributacaoIssqn: string
{
    case Tributavel = '1';
    case Imunidade = '2';
    case Exportacao = '3';
    case NaoIncidencia = '4';

    public function descricao(): string
    {
        return match ($this) {
            self::Tributavel => 'Operação tributável',
            self::Imunidade => 'Imunidade',
            self::Exportacao => 'Exportação de serviço',
            self::NaoIncidencia => 'Não incidência',
        };
    }
}
