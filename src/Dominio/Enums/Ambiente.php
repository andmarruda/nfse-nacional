<?php

declare(strict_types=1);

namespace Andmarruda\NfseNacional\Dominio\Enums;

use Andmarruda\NfseNacional\Dominio\Erros\ErroDeConfiguracao;

/**
 * Ambiente de execução. "Produção restrita" é o único ambiente de testes; o `tpAmb` 2 do XML
 * o chama de "Homologação", mas é o mesmo ambiente.
 */
enum Ambiente: string
{
    case Producao = 'producao';
    case ProducaoRestrita = 'producao_restrita';

    /**
     * Aceita `homologacao` como sinônimo de `producao_restrita`.
     */
    public static function deTexto(string $texto): self
    {
        return match (strtolower(trim($texto))) {
            'producao', 'produção' => self::Producao,
            'producao_restrita', 'homologacao', 'homologação' => self::ProducaoRestrita,
            default => throw new ErroDeConfiguracao(
                "Ambiente desconhecido: '{$texto}'. Use 'producao' ou 'producao_restrita'.",
            ),
        };
    }

    /** Valor de `tpAmb` no XML e `tipoAmbiente` no JSON da Sefin. */
    public function tpAmb(): int
    {
        return match ($this) {
            self::Producao => 1,
            self::ProducaoRestrita => 2,
        };
    }

    /** Valor de `TipoAmbiente` nas respostas do ADN. */
    public function nomeAdn(): string
    {
        return match ($this) {
            self::Producao => 'PRODUCAO',
            self::ProducaoRestrita => 'HOMOLOGACAO',
        };
    }
}
