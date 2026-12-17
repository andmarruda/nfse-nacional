<?php

declare(strict_types=1);

namespace Andmarruda\NfseNacional\Dominio\Enums;

/**
 * Cada API do governo é um sistema com base própria. O valor é a chave em `nfse.sistemas`.
 */
enum Sistema: string
{
    case Sefin = 'sefin';
    case AdnContribuintes = 'adn_contribuintes';
    case AdnMunicipios = 'adn_municipios';
    case AdnRecepcao = 'adn_recepcao';
    case AdnParametrizacao = 'adn_parametrizacao';
    case AdnDanfse = 'adn_danfse';
    case CncRecepcao = 'cnc_recepcao';
    case CncMunicipio = 'cnc_municipio';
    case CncConsulta = 'cnc_consulta';
}
