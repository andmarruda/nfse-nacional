<?php

declare(strict_types=1);

namespace Andmarruda\NfseNacional;

use Andmarruda\NfseNacional\Dominio\Catalogos\Tabela;
use Andmarruda\NfseNacional\Dominio\Erros\ErroDeConfiguracao;

/**
 * Catálogos de domínio embarcados (SPEC-14). Cada tabela é carregada na primeira vez que é
 * pedida, nunca no boot do provider.
 *
 * ```php
 * Catalogo::municipios()->codigoDe('Ribeirão Preto', ['uf' => 'SP']);   // '3543402'
 * Catalogo::servicos()->descricao('010401');
 * Catalogo::servicos()->buscar('desenvolvimento');
 * Catalogo::rejeicoes()->obter('E0625');                                 // mensagem oficial e dica
 * ```
 */
final class Catalogo
{
    /** @var array<string, Tabela> */
    private static array $carregados = [];

    public static function municipios(): Tabela
    {
        return self::carregar('municipios');
    }

    /** Países por código ISO 3166-1 alfa-2. */
    public static function paises(): Tabela
    {
        return self::carregar('paises');
    }

    /** Serviços nacionais (`cTribNac`, 6 dígitos). */
    public static function servicos(): Tabela
    {
        return self::carregar('servicos');
    }

    /** Nomenclatura Brasileira de Serviços (9 dígitos, sem pontos). */
    public static function nbs(): Tabela
    {
        return self::carregar('nbs');
    }

    /** Indicadores de operação do IBS/CBS (`cIndOp`, 6 dígitos). */
    public static function indicadoresDeOperacao(): Tabela
    {
        return self::carregar('indicadores_operacao');
    }

    /** Rejeições da Sefin/ADN com a mensagem oficial e, quando conhecida, a dica do pacote. */
    public static function rejeicoes(): Tabela
    {
        return self::carregar('rejeicoes');
    }

    /** Esquece o que foi carregado (para testes). */
    public static function esquecer(): void
    {
        self::$carregados = [];
    }

    private static function carregar(string $nome): Tabela
    {
        if (isset(self::$carregados[$nome])) {
            return self::$carregados[$nome];
        }

        $arquivo = dirname(__DIR__) . '/resources/catalogos/' . $nome . '.php';
        if (! is_file($arquivo)) {
            throw new ErroDeConfiguracao("Catálogo '{$nome}' ausente em {$arquivo}. Reinstale o pacote.");
        }

        /** @var array{cabecalho: array{fonte: string, versao: string, sha256: string}, itens: array<array-key, array<string, string>>} $dados */
        $dados = require $arquivo;

        return self::$carregados[$nome] = new Tabela($dados['cabecalho'], $dados['itens']);
    }
}
