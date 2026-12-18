<?php

declare(strict_types=1);

namespace Andmarruda\NfseNacional\Dominio\Enums;

/**
 * Motivo da emissão da DPS pelo tomador ou intermediário.
 *
 * XSD: `TSMotivoEmisTI` (campo `cMotivoEmisTI`). O valor é o código oficial; o teste compara com as
 * enumerações dos metadados de todos os leiautes.
 */
enum MotivoEmissaoPorTerceiro: string
{
    case ImportacaoDeServico = '1';
    case ObrigadoPorLegislacaoMunicipal = '2';
    case RecusaDeEmissaoPeloPrestador = '3';
    case RejeicaoDaNfsePeloTomador = '4';

    public function descricao(): string
    {
        return match ($this) {
            self::ImportacaoDeServico => 'Importação de serviço',
            self::ObrigadoPorLegislacaoMunicipal => 'Tomador/intermediário obrigado a emitir NFS-e por legislação municipal',
            self::RecusaDeEmissaoPeloPrestador => 'Tomador/intermediário emitindo NFS-e por recusa de emissão pelo prestador',
            self::RejeicaoDaNfsePeloTomador => 'Tomador/intermediário emitindo por rejeitar a NFS-e emitida pelo prestador',
        };
    }
}
