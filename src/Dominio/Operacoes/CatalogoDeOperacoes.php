<?php

declare(strict_types=1);

namespace Andmarruda\NfseNacional\Dominio\Operacoes;

use Andmarruda\NfseNacional\Dominio\Enums\MetodoHttp;
use Andmarruda\NfseNacional\Dominio\Enums\Sistema;

/**
 * Consulta sobre a lista fechada de operações. O teste FF-01 compara este catálogo com os
 * Swaggers guardados em `docs/referencia/openapi`.
 */
final class CatalogoDeOperacoes
{
    /**
     * @return list<Operacao>
     */
    public static function todas(): array
    {
        return Operacao::cases();
    }

    /**
     * @return list<Operacao>
     */
    public static function doSistema(Sistema $sistema): array
    {
        return array_values(array_filter(
            Operacao::cases(),
            static fn(Operacao $o): bool => $o->sistema() === $sistema,
        ));
    }

    /**
     * Encontra pela forma do Swagger: método e path (nomes dos parâmetros não importam; a caixa do path importa).
     */
    public static function buscar(Sistema $sistema, MetodoHttp $metodo, string $path): ?Operacao
    {
        $alvo = self::normalizar($path);

        foreach (self::doSistema($sistema) as $operacao) {
            if ($operacao->metodo() === $metodo && self::normalizar($operacao->path()) === $alvo) {
                return $operacao;
            }
        }

        return null;
    }

    /**
     * Pares do Swagger que o pacote deliberadamente não mapeia, cada um com o motivo.
     *
     * @return list<array{sistema: Sistema, metodo: MetodoHttp, path: string, motivo: string}>
     */
    public static function exclusoes(): array
    {
        return [
            [
                'sistema' => Sistema::Sefin,
                'metodo' => MetodoHttp::Get,
                'path' => '/DANFSe',
                'motivo' => 'Responde 501: o DANFSe saiu da Sefin. O pacote gera o PDF localmente (NT 008 v1.02).',
            ],
            [
                'sistema' => Sistema::Sefin,
                'metodo' => MetodoHttp::Get,
                'path' => '/ParametrosMunicipais',
                'motivo' => 'Responde 501: os parâmetros municipais foram movidos para o ADN (adn_parametrizacao).',
            ],
        ];
    }

    public static function estaExcluida(Sistema $sistema, MetodoHttp $metodo, string $path): bool
    {
        $alvo = self::normalizar($path);

        foreach (self::exclusoes() as $e) {
            if ($e['sistema'] === $sistema && $e['metodo'] === $metodo && self::normalizar($e['path']) === $alvo) {
                return true;
            }
        }

        return false;
    }

    /** Troca o nome de cada `{parametro}` por `{}`. */
    public static function normalizar(string $path): string
    {
        return (string) preg_replace('/\{[^}]*\}/', '{}', $path);
    }
}
