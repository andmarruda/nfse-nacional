<?php

declare(strict_types=1);

namespace Andmarruda\NfseNacional\Tests\Apoio;

use Andmarruda\NfseNacional\Dominio\Leiaute\ArvoreDeCampos;

/** DPS mínima à mão, forma canônica do 1.01, para testar o leiaute antes de existir `Dps`. */
final class DpsMinima
{
    public const ID = 'DPS351110211122233300018100090000000000000001';

    public static function arvore(): ArvoreDeCampos
    {
        return ArvoreDeCampos::de([
            '@versao' => '1.01',
            'infDPS.@Id' => self::ID,
            'infDPS.tpAmb' => '2',
            'infDPS.dhEmi' => '2026-12-01T10:00:00-03:00',
            'infDPS.verAplic' => 'nfse-nacional/1.0',
            'infDPS.serie' => '900',
            'infDPS.nDPS' => '1',
            'infDPS.dCompet' => '2026-12-01',
            'infDPS.tpEmit' => '1',
            'infDPS.cLocEmi' => '3511102',
            'infDPS.prest.CNPJ' => '11222333000181',
            'infDPS.prest.regTrib.opSimpNac' => '1',
            'infDPS.prest.regTrib.regEspTrib' => '0',
            'infDPS.toma.CNPJ' => '11444777000161',
            'infDPS.toma.xNome' => 'TOMADOR DE TESTE LTDA',
            'infDPS.serv.locPrest.cLocPrestacao' => '3511102',
            'infDPS.serv.cServ.cTribNac' => '010401',
            'infDPS.serv.cServ.xDescServ' => 'Serviço de teste: ação & reação',
            'infDPS.valores.vServPrest.vServ' => '100.00',
            'infDPS.valores.trib.tribMun.tribISSQN' => '1',
            'infDPS.valores.trib.tribMun.tpRetISSQN' => '1',
            'infDPS.valores.trib.totTrib.indTotTrib' => '0',
        ]);
    }
}
