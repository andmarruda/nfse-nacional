<?php

declare(strict_types=1);

namespace Andmarruda\NfseNacional\Tests\Apoio;

use Andmarruda\NfseNacional\Dominio\Enums\Ambiente;
use Andmarruda\NfseNacional\Dominio\Enums\TipoEmitente;
use Andmarruda\NfseNacional\Dominio\Valores\CodigoMunicipio;
use Andmarruda\NfseNacional\Dominio\Valores\IdDps;
use Andmarruda\NfseNacional\Dominio\Valores\Inscricao;
use Andmarruda\NfseNacional\Dps;

/** DPS mínima válida no leiaute 1.02, montada pela API fluente, para os testes partirem dela. */
final class DpsDeTeste
{
    public const CNPJ_PRESTADOR = '11222333000181';

    public const CNPJ_TOMADOR = '11444777000161';

    public const MUNICIPIO = '3550308';

    public static function base(): Dps
    {
        $id = IdDps::montar(CodigoMunicipio::de(self::MUNICIPIO), Inscricao::de(self::CNPJ_PRESTADOR), 900, 1);

        return Dps::nova()
            ->id($id)
            ->ambiente(Ambiente::ProducaoRestrita)
            ->emitidaEm('2026-12-10T10:00:00-03:00')
            ->versaoDoAplicativo('nfse-nacional/teste')
            ->serie(900)
            ->numero(1)
            ->competencia('2026-12-10')
            ->emitidaPor(TipoEmitente::Prestador)
            ->finalidade()
            ->localDeEmissao(self::MUNICIPIO)
            ->prestador(cnpj: self::CNPJ_PRESTADOR)
            ->simplesNacional()
            ->destinatarioIgualAoTomador()
            ->tomador(cnpj: self::CNPJ_TOMADOR, nome: 'TOMADOR DE TESTE LTDA')
            ->prestadoEm(self::MUNICIPIO)
            ->servico('010401', 'Serviço de teste')
            ->valor('1500.00')
            ->issTributavel()
            ->semTotalDeTributos();
    }
}
