<?php

declare(strict_types=1);

namespace Andmarruda\NfseNacional\Infra\Http;

use Andmarruda\NfseNacional\Dominio\Erros\Apontamento;
use Andmarruda\NfseNacional\Dominio\Transporte\Resposta;

/**
 * Lê o corpo de erro das APIs, que vem em duas formas: `erros[]` (emissão) e `erro{}` (demais).
 * As duas viram uma lista. Corpo que não é JSON nunca estoura: vira lista vazia e um texto curto.
 */
final class CorpoDeErro
{
    public const LIMITE_DO_TRECHO = 300;

    /**
     * @return list<Apontamento>
     */
    public static function apontamentos(Resposta $resposta): array
    {
        $json = $resposta->json();
        if ($json === null) {
            return [];
        }

        $itens = [];
        if (isset($json['erros']) && is_array($json['erros'])) {
            $itens = array_values($json['erros']);
        } elseif (isset($json['erro']) && is_array($json['erro'])) {
            $itens = [$json['erro']];
        }

        $saida = [];
        foreach ($itens as $item) {
            if (! is_array($item)) {
                continue;
            }
            $codigo = self::texto($item['codigo'] ?? null);
            $descricao = self::texto($item['descricao'] ?? null);
            if ($codigo === '' && $descricao === '') {
                continue;
            }
            $complemento = self::texto($item['complemento'] ?? null);
            $saida[] = new Apontamento($codigo, $descricao, $complemento === '' ? null : $complemento);
        }

        return $saida;
    }

    /** Id da DPS que a Sefin conseguiu ler da requisição (`idDPS`, só na emissão). */
    public static function idDps(Resposta $resposta): ?string
    {
        $valor = $resposta->json()['idDPS'] ?? $resposta->json()['idDps'] ?? null;

        return is_string($valor) && $valor !== '' ? $valor : null;
    }

    /** Começo do corpo, uma linha, sem estourar mensagem nem log. */
    public static function trecho(Resposta $resposta): string
    {
        $corpo = trim((string) preg_replace('/\s+/u', ' ', $resposta->corpo));
        if ($corpo === '') {
            return '(corpo vazio)';
        }

        return mb_strlen($corpo) > self::LIMITE_DO_TRECHO ? mb_substr($corpo, 0, self::LIMITE_DO_TRECHO) . '…' : $corpo;
    }

    private static function texto(mixed $valor): string
    {
        return is_scalar($valor) ? trim((string) $valor) : '';
    }
}
