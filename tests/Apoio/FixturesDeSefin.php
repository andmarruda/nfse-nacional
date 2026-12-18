<?php

declare(strict_types=1);

namespace Andmarruda\NfseNacional\Tests\Apoio;

use Andmarruda\NfseNacional\Dominio\Transporte\Resposta;
use Andmarruda\NfseNacional\Infra\Xml\Codec;
use RuntimeException;

/** Respostas JSON sintéticas da Sefin (`tests/Fixtures/sefin`). */
final class FixturesDeSefin
{
    public const ARQUIVO_NFSE = __DIR__ . '/../Fixtures/xml/1.02/nfse-01-simples-me-epp-tomador-pj.xml';

    public static function xmlDaNfse(): string
    {
        return (string) file_get_contents(self::ARQUIVO_NFSE);
    }

    public static function corpo(string $nome): string
    {
        $arquivo = __DIR__ . "/../Fixtures/sefin/{$nome}.json";
        if (! is_file($arquivo)) {
            throw new RuntimeException("Fixture inexistente: {$nome}");
        }

        return str_replace('{{NFSE_GZIP_B64}}', (new Codec())->compactar(self::xmlDaNfse()), (string) file_get_contents($arquivo));
    }

    /**
     * @param  array<string, string>  $cabecalhos
     */
    public static function resposta(string $nome, int $status, array $cabecalhos = []): Resposta
    {
        return new Resposta($status, ['content-type' => 'application/json'] + $cabecalhos, self::corpo($nome));
    }
}
