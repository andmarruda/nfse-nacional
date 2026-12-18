<?php

declare(strict_types=1);

namespace Andmarruda\NfseNacional\Dominio\Leiaute;

use Andmarruda\NfseNacional\Dominio\Erros\CampoDesconhecido;
use DateTimeInterface;
use Stringable;

/**
 * Árvore imutável de valores endereçada por caminho (ADR-0003).
 *
 * Caminho: segmentos separados por ponto. `serv.cServ.cTribNac`. Grupo repetido leva índice:
 * `IBSCBS.imovel.gUnidImob[0].xCampo`. Atributo é um segmento que começa com `@`: `infDPS.@Id`.
 * Os caminhos são relativos ao elemento raiz do documento.
 */
final class ArvoreDeCampos
{
    private const SEGMENTO = '/^(?:@[A-Za-z_][A-Za-z0-9_]*|[A-Za-z_][A-Za-z0-9_]*(?:\[\d+\])?)$/';

    /**
     * @param  array<string, string|int|Stringable|DateTimeInterface>  $valores
     */
    private function __construct(private readonly array $valores) {}

    public static function vazia(): self
    {
        return new self([]);
    }

    /**
     * @param  array<string, string|int|Stringable|DateTimeInterface>  $valores  caminho => valor
     */
    public static function de(array $valores): self
    {
        $arvore = self::vazia();
        foreach ($valores as $caminho => $valor) {
            $arvore = $arvore->com((string) $caminho, $valor);
        }

        return $arvore;
    }

    public static function caminhoValido(string $caminho): bool
    {
        if ($caminho === '') {
            return false;
        }

        $segmentos = explode('.', $caminho);
        foreach ($segmentos as $posicao => $segmento) {
            if (preg_match(self::SEGMENTO, $segmento) !== 1) {
                return false;
            }
            if ($segmento[0] === '@' && $posicao !== array_key_last($segmentos)) {
                return false;
            }
        }

        return true;
    }

    public function com(string $caminho, string|int|Stringable|DateTimeInterface $valor): self
    {
        if (! self::caminhoValido($caminho)) {
            throw new CampoDesconhecido("Caminho de campo inválido: '{$caminho}'.");
        }

        $valores = $this->valores;
        unset($valores[$caminho]);
        $valores[$caminho] = $valor;

        return new self($valores);
    }

    /**
     * Remove o caminho e tudo que está abaixo dele.
     */
    public function sem(string $caminho): self
    {
        return new self(array_filter($this->valores, static fn(string $c): bool => ! self::sob($c, $caminho), ARRAY_FILTER_USE_KEY));
    }

    public function obter(string $caminho): string|int|Stringable|DateTimeInterface|null
    {
        return $this->valores[$caminho] ?? null;
    }

    public function obterTexto(string $caminho): ?string
    {
        $valor = $this->valores[$caminho] ?? null;

        return match (true) {
            $valor === null => null,
            $valor instanceof DateTimeInterface => $valor->format(DATE_ATOM),
            default => (string) $valor,
        };
    }

    /** Existe a folha ou algo abaixo dela. */
    public function tem(string $caminho): bool
    {
        foreach (array_keys($this->valores) as $c) {
            if (self::sob($c, $caminho)) {
                return true;
            }
        }

        return false;
    }

    public function estaVazia(): bool
    {
        return $this->valores === [];
    }

    /**
     * @return array<string, string|int|Stringable|DateTimeInterface>
     */
    public function todos(): array
    {
        return $this->valores;
    }

    /**
     * @return list<string>
     */
    public function caminhos(): array
    {
        return array_map(strval(...), array_keys($this->valores));
    }

    /**
     * Índices presentes de um grupo repetido: `indices('a.g')` com `a.g[0].x` e `a.g[2].x` → `[0, 2]`.
     *
     * @return list<int>
     */
    public function indices(string $caminhoDoGrupo): array
    {
        $indices = [];
        $inicio = $caminhoDoGrupo . '[';
        foreach (array_keys($this->valores) as $c) {
            if (str_starts_with($c, $inicio) && preg_match('/^(\d+)\]/', substr($c, strlen($inicio)), $m) === 1) {
                $indices[(int) $m[1]] = true;
            }
        }
        $lista = array_keys($indices);
        sort($lista);

        return $lista;
    }

    /**
     * Sub-árvore sob `$prefixo`, com o prefixo retirado.
     */
    public function dentroDe(string $prefixo): self
    {
        $novos = [];
        foreach ($this->valores as $caminho => $valor) {
            $caminho = (string) $caminho;
            if (str_starts_with($caminho, $prefixo . '.')) {
                $novos[substr($caminho, strlen($prefixo) + 1)] = $valor;
            }
        }

        return new self($novos);
    }

    public function comPrefixo(string $prefixo): self
    {
        $novos = [];
        foreach ($this->valores as $caminho => $valor) {
            $novos[$prefixo . '.' . $caminho] = $valor;
        }

        return new self($novos);
    }

    /**
     * Move tudo que está em `$de` (a folha, ou o grupo e seus filhos) para `$para`. Preserva índices e ordem.
     */
    public function mover(string $de, string $para): self
    {
        $novos = [];
        foreach ($this->valores as $caminho => $valor) {
            $caminho = (string) $caminho;
            if (self::sob($caminho, $de)) {
                $caminho = $para . substr($caminho, strlen($de));
            }
            $novos[$caminho] = $valor;
        }

        return new self($novos);
    }

    public function mesclar(self $outra): self
    {
        return new self($this->valores + $outra->valores);
    }

    private static function sob(string $caminho, string $prefixo): bool
    {
        if ($caminho === $prefixo) {
            return true;
        }

        $resto = substr($caminho, strlen($prefixo));

        return str_starts_with($caminho, $prefixo) && ($resto[0] === '.' || $resto[0] === '[');
    }
}
