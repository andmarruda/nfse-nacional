<?php

declare(strict_types=1);

namespace Andmarruda\NfseNacional\Dominio\Enums;

/**
 * Tipo de retenção de PIS/COFINS/CSLL.
 *
 * XSD: `TSTipoRetPISCofins` (campo `valores.trib.tribFed.piscofins.tpRetPisCofins`). O valor é o código oficial; o teste compara com as
 * enumerações dos metadados de todos os leiautes.
 */
enum TipoRetencaoPisCofins: string
{
    case NaoRetidos = '0';
    case PisCofinsRetidos = '1';
    case PisCofinsNaoRetidos = '2';
    case PisCofinsCsllRetidos = '3';
    case PisCofinsRetidosCsllNao = '4';
    case PisRetido = '5';
    case CofinsRetido = '6';
    case CofinsCsllRetidos = '7';
    case CsllRetido = '8';
    case PisCsllRetidos = '9';

    public function descricao(): string
    {
        return match ($this) {
            self::NaoRetidos => 'PIS/COFINS/CSLL não retidos',
            self::PisCofinsRetidos => 'PIS/COFINS retidos',
            self::PisCofinsNaoRetidos => 'PIS/COFINS não retidos',
            self::PisCofinsCsllRetidos => 'PIS/COFINS/CSLL retidos',
            self::PisCofinsRetidosCsllNao => 'PIS/COFINS retidos, CSLL não retido',
            self::PisRetido => 'PIS retido, COFINS/CSLL não retidos',
            self::CofinsRetido => 'COFINS retido, PIS/CSLL não retidos',
            self::CofinsCsllRetidos => 'PIS não retido, COFINS/CSLL retidos',
            self::CsllRetido => 'PIS/COFINS não retidos, CSLL retido',
            self::PisCsllRetidos => 'COFINS não retido, PIS/CSLL retidos',
        };
    }
}
