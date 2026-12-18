<?php

declare(strict_types=1);

namespace Andmarruda\NfseNacional\Infra\Leiaute;

/**
 * Leiaute 1.02 (NT 009, pacote XSD de 08/12/2026). É a forma canônica da árvore de campos,
 * então não tem ajustes: o que a `Dps` grava é o que este leiaute serializa.
 */
final class LeiauteV102 extends LeiauteGuiadoPorMetadados
{
    public const PACOTE = '1.02-20261208';

    public static function padrao(): self
    {
        return new self(CarregadorDeMetadados::carregar(self::PACOTE), CarregadorDeMetadados::pastaDosXsd(self::PACOTE));
    }
}
