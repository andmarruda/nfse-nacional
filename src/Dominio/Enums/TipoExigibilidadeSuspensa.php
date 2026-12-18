<?php

declare(strict_types=1);

namespace Andmarruda\NfseNacional\Dominio\Enums;

/**
 * Opção de exigibilidade suspensa do ISSQN.
 *
 * XSD: `TSOpExigSuspensa` (campo `valores.trib.tribMun.exigSusp.tpSusp`). O valor é o código oficial; o teste compara com as
 * enumerações dos metadados de todos os leiautes.
 */
enum TipoExigibilidadeSuspensa: string
{
    case DecisaoJudicial = '1';
    case ProcessoAdministrativo = '2';

    public function descricao(): string
    {
        return match ($this) {
            self::DecisaoJudicial => 'Exigibilidade suspensa por decisão judicial',
            self::ProcessoAdministrativo => 'Exigibilidade suspensa por processo administrativo',
        };
    }
}
