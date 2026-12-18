<?php

declare(strict_types=1);

namespace Andmarruda\NfseNacional\Dominio\Leiaute;

use Andmarruda\NfseNacional\Dominio\Erros\CampoDesconhecido;
use Andmarruda\NfseNacional\Dominio\Erros\ErroDeValidacao;

/**
 * Todos os caminhos de campo que existem em pelo menos um leiaute conhecido, para uma raiz.
 *
 * Os caminhos são relativos a um elemento interno (na DPS, `infDPS`): `serv.cServ.cTribNac`,
 * `prest.regTrib.opSimpNac`, `@Id`. Índices de grupos repetidos (`gUnidImob[0]`) não contam na
 * comparação. É o que garante "100% dos campos" sem um método por campo (SPEC-05).
 */
final class CatalogoDeCaminhos
{
    /** @var array<string, string> caminho de folha => tipo simples (último leiaute que o define) */
    private array $folhas = [];

    /** @var array<string, true> caminhos que são grupos (têm filhos) */
    private array $grupos = [];

    /**
     * @param  list<MetadadosDoLeiaute>  $leiautes
     */
    public function __construct(array $leiautes, private readonly string $raiz = 'DPS', private readonly string $interno = 'infDPS')
    {
        foreach ($leiautes as $metadados) {
            $tipoRaiz = $metadados->tipoDaRaiz($this->raiz);
            $dados = $metadados->complexo($tipoRaiz);

            $interno = $this->elementoInterno($metadados, $dados['elementos']);
            if ($interno === null) {
                continue;
            }

            $this->percorrer($metadados, $interno, '');
        }
    }

    public function ehFolha(string $caminho): bool
    {
        return isset($this->folhas[self::normalizar($caminho)]);
    }

    public function ehGrupo(string $caminho): bool
    {
        return isset($this->grupos[self::normalizar($caminho)]);
    }

    /**
     * @throws CampoDesconhecido
     * @throws ErroDeValidacao  quando o caminho é um grupo, não um campo
     */
    public function exigirFolha(string $caminho): void
    {
        $normal = self::normalizar($caminho);

        if (isset($this->folhas[$normal])) {
            return;
        }

        if (isset($this->grupos[$normal])) {
            $filhos = implode(', ', array_slice($this->filhosDe($normal), 0, 6));

            throw new ErroDeValidacao("'{$caminho}' é um grupo, não um campo. Informe um de seus campos, por exemplo: {$filhos}.");
        }

        $sugestoes = $this->sugerir($normal);
        $dica = $sugestoes === [] ? '' : ' Você quis dizer: ' . implode(', ', $sugestoes) . '?';

        throw new CampoDesconhecido("O campo '{$caminho}' não existe em nenhum leiaute da DPS conhecido por este pacote.{$dica}");
    }

    /**
     * Caminhos de folha, em ordem alfabética.
     *
     * @return list<string>
     */
    public function folhas(): array
    {
        $caminhos = array_keys($this->folhas);
        sort($caminhos);

        return $caminhos;
    }

    /**
     * @return list<string> até 3 caminhos parecidos
     */
    public function sugerir(string $caminho): array
    {
        $normal = self::normalizar($caminho);
        $ultimo = self::ultimoSegmento($normal);
        $pontuados = [];

        foreach (array_keys($this->folhas) as $candidato) {
            $mesmoNome = strcasecmp(self::ultimoSegmento($candidato), $ultimo) === 0;
            $distancia = levenshtein(strtolower($normal), strtolower($candidato));
            $nota = ($mesmoNome ? 0 : 5) + $distancia;
            if ($mesmoNome || $distancia <= max(3, intdiv(strlen($normal), 4))) {
                $pontuados[$candidato] = $nota;
            }
        }

        asort($pontuados);

        return array_slice(array_map(strval(...), array_keys($pontuados)), 0, 3);
    }

    public static function normalizar(string $caminho): string
    {
        return (string) preg_replace('/\[\d+\]/', '', $caminho);
    }

    private static function ultimoSegmento(string $caminho): string
    {
        $posicao = strrpos($caminho, '.');

        return $posicao === false ? $caminho : substr($caminho, $posicao + 1);
    }

    /**
     * @return list<string>
     */
    private function filhosDe(string $grupo): array
    {
        $filhos = [];
        foreach (array_keys($this->folhas) as $folha) {
            if (str_starts_with($folha, $grupo . '.')) {
                $filhos[] = $folha;
            }
        }
        sort($filhos);

        return $filhos;
    }

    /**
     * @param  list<array<string, mixed>>  $itens
     */
    private function elementoInterno(MetadadosDoLeiaute $metadados, array $itens): ?string
    {
        foreach ($this->elementos($itens) as $item) {
            if (($item['nome'] ?? null) === $this->interno && is_string($item['tipo'] ?? null)) {
                return $item['tipo'];
            }
        }

        return null;
    }

    private function percorrer(MetadadosDoLeiaute $metadados, string $tipo, string $prefixo): void
    {
        $dados = $metadados->complexo($tipo);

        foreach ($dados['atributos'] as $atributo) {
            $this->registrar($prefixo === '' ? '@' . $atributo['nome'] : $prefixo . '.@' . $atributo['nome'], $atributo['tipo']);
        }

        foreach ($this->elementos($dados['elementos']) as $item) {
            $nome = $item['nome'] ?? null;
            $tipoDoFilho = $item['tipo'] ?? null;
            if (! is_string($nome) || ! is_string($tipoDoFilho)) {
                continue;
            }

            $caminho = $prefixo === '' ? $nome : $prefixo . '.' . $nome;

            if ($metadados->ehComplexo($tipoDoFilho)) {
                $this->grupos[$caminho] = true;
                $this->percorrer($metadados, $tipoDoFilho, $caminho);
            } else {
                $this->registrar($caminho, $tipoDoFilho);
            }
        }
    }

    private function registrar(string $caminho, string $tipo): void
    {
        $this->folhas[$caminho] = $tipo;
    }

    /**
     * Elementos (sem `ref`) de uma lista de itens, achatando sequence e choice.
     *
     * @param  list<array<string, mixed>>  $itens
     * @return list<array<string, mixed>>
     */
    private function elementos(array $itens): array
    {
        $saida = [];
        foreach ($itens as $item) {
            foreach (['sequencia' => 'itens', 'escolha' => 'opcoes'] as $grupo => $chave) {
                if (isset($item[$grupo]) && is_array($item[$grupo])) {
                    $filhos = $item[$grupo][$chave] ?? [];
                    /** @var list<array<string, mixed>> $filhos */
                    $filhos = is_array($filhos) ? array_values(array_filter($filhos, is_array(...))) : [];
                    array_push($saida, ...$this->elementos($filhos));

                    continue 2;
                }
            }

            if (isset($item['nome']) && ! isset($item['ref'])) {
                $saida[] = $item;
            }
        }

        return $saida;
    }
}
