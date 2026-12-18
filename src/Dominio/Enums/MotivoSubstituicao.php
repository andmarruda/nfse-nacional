<?php

declare(strict_types=1);

namespace Andmarruda\NfseNacional\Dominio\Enums;

/**
 * Código de justificativa para substituição de NFS-e.
 *
 * XSD: `TSCodJustSubst` (campo `subst.cMotivo`). O valor é o código oficial; o teste compara com as
 * enumerações dos metadados de todos os leiautes.
 */
enum MotivoSubstituicao: string
{
    case DesenquadramentoDoSimples = '01';
    case EnquadramentoNoSimples = '02';
    case InclusaoRetroativaDeImunidade = '03';
    case ExclusaoRetroativaDeImunidade = '04';
    case RejeicaoPeloTomadorOuIntermediario = '05';
    case Outros = '99';

    public function descricao(): string
    {
        return match ($this) {
            self::DesenquadramentoDoSimples => 'Desenquadramento de NFS-e do Simples Nacional',
            self::EnquadramentoNoSimples => 'Enquadramento de NFS-e no Simples Nacional',
            self::InclusaoRetroativaDeImunidade => 'Inclusão retroativa de imunidade/isenção para NFS-e',
            self::ExclusaoRetroativaDeImunidade => 'Exclusão retroativa de imunidade/isenção para NFS-e',
            self::RejeicaoPeloTomadorOuIntermediario => 'Rejeição de NFS-e pelo tomador ou pelo intermediário responsável pelo recolhimento do tributo',
            self::Outros => 'Outros',
        };
    }
}
