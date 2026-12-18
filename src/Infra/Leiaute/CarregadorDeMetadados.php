<?php

declare(strict_types=1);

namespace Andmarruda\NfseNacional\Infra\Leiaute;

use Andmarruda\NfseNacional\Dominio\Erros\ErroDeConfiguracao;
use Andmarruda\NfseNacional\Dominio\Leiaute\MetadadosDoLeiaute;

/**
 * Lê `resources/leiautes/<pacote>.php`, gerado por `tools/gerar-leiaute`.
 */
final class CarregadorDeMetadados
{
    public static function pastaDeRecursos(): string
    {
        return dirname(__DIR__, 3) . '/resources';
    }

    public static function pastaDosXsd(string $pacote): string
    {
        return self::pastaDeRecursos() . '/xsd/' . $pacote;
    }

    public static function carregar(string $pacote): MetadadosDoLeiaute
    {
        if (preg_match('/^[A-Za-z0-9._-]+$/', $pacote) !== 1) {
            throw new ErroDeConfiguracao("Nome de pacote de leiaute inválido: '{$pacote}'.");
        }

        $arquivo = self::pastaDeRecursos() . '/leiautes/' . $pacote . '.php';
        if (! is_file($arquivo)) {
            throw new ErroDeConfiguracao("O pacote de leiaute '{$pacote}' não está instalado ({$arquivo} não existe). Atualize o pacote nfse-nacional ou rode `composer gerar-leiautes`.");
        }

        $dados = require $arquivo;
        if (! is_array($dados)) {
            throw new ErroDeConfiguracao("Metadados de leiaute malformados em {$arquivo}.");
        }

        /** @var array<string, mixed> $dados */
        return new MetadadosDoLeiaute($dados);
    }
}
