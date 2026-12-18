<?php

declare(strict_types=1);

namespace Andmarruda\NfseNacional\Dominio\Enums;

/**
 * Regime especial de tributação.
 *
 * XSD: `TSRegEspTrib` (campo `prest.regTrib.regEspTrib`). O valor é o código oficial; o teste compara com as
 * enumerações dos metadados de todos os leiautes.
 */
enum RegimeEspecial: string
{
    case Nenhum = '0';
    case AtoCooperado = '1';
    case Estimativa = '2';
    case MicroempresaMunicipal = '3';
    case NotarioOuRegistrador = '4';
    case ProfissionalAutonomo = '5';
    case SociedadeDeProfissionais = '6';
    case Outros = '9';

    public function descricao(): string
    {
        return match ($this) {
            self::Nenhum => 'Nenhum',
            self::AtoCooperado => 'Ato cooperado (cooperativa)',
            self::Estimativa => 'Estimativa',
            self::MicroempresaMunicipal => 'Microempresa municipal',
            self::NotarioOuRegistrador => 'Notário ou registrador',
            self::ProfissionalAutonomo => 'Profissional autônomo',
            self::SociedadeDeProfissionais => 'Sociedade de profissionais',
            self::Outros => 'Outros',
        };
    }
}
