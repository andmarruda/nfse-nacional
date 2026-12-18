<?php

declare(strict_types=1);

namespace Andmarruda\NfseNacional\Dominio\Enums;

/**
 * Tipo de imunidade do ISSQN (só para tribISSQN = imunidade).
 *
 * XSD: `TSTipoImunidadeISSQN` (campo `valores.trib.tribMun.tpImunidade`). O valor é o código oficial; o teste compara com as
 * enumerações dos metadados de todos os leiautes.
 */
enum TipoImunidade: string
{
    case NaoInformada = '0';
    case PatrimonioRendaOuServicos = '1';
    case Templos = '2';
    case PartidosSindicatosEInstituicoes = '3';
    case LivrosJornaisEPeriodicos = '4';
    case FonogramasEVideofonogramas = '5';

    public function descricao(): string
    {
        return match ($this) {
            self::NaoInformada => 'Imunidade (tipo não informado na nota de origem)',
            self::PatrimonioRendaOuServicos => 'Patrimônio, renda ou serviços, uns dos outros (CF88, art. 150, VI, a)',
            self::Templos => 'Templos de qualquer culto (CF88, art. 150, VI, b)',
            self::PartidosSindicatosEInstituicoes => 'Partidos políticos, entidades sindicais dos trabalhadores, instituições de educação e de assistência social sem fins lucrativos (CF88, art. 150, VI, c)',
            self::LivrosJornaisEPeriodicos => 'Livros, jornais, periódicos e o papel destinado à sua impressão (CF88, art. 150, VI, d)',
            self::FonogramasEVideofonogramas => 'Fonogramas e videofonogramas musicais produzidos no Brasil (CF88, art. 150, VI, e)',
        };
    }
}
