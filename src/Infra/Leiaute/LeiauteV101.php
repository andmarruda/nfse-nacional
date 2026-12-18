<?php

declare(strict_types=1);

namespace Andmarruda\NfseNacional\Infra\Leiaute;

/**
 * Leiaute 1.01 (NT 004, fevereiro/2026). Até a T-028 a forma canônica da árvore é a do 1.01,
 * então não há ajustes. A T-028 troca a forma canônica para a do 1.02 e passa a declarar aqui
 * os ajustes 1.02 → 1.01.
 */
final class LeiauteV101 extends LeiauteGuiadoPorMetadados
{
    public static function padrao(): self
    {
        return self::doPacote('1.01');
    }

    /** Ex.: `1.01-prodrest-20261124`, os pacotes intermediários da produção restrita. */
    public static function doPacote(string $pacote): self
    {
        return new self(CarregadorDeMetadados::carregar($pacote), CarregadorDeMetadados::pastaDosXsd($pacote));
    }
}
