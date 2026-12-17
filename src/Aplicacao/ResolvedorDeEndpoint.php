<?php

declare(strict_types=1);

namespace Andmarruda\NfseNacional\Aplicacao;

use Andmarruda\NfseNacional\Dominio\Enums\Ambiente;
use Andmarruda\NfseNacional\Dominio\Erros\EndpointIndisponivel;
use Andmarruda\NfseNacional\Dominio\Erros\ErroDeValidacao;
use Andmarruda\NfseNacional\Dominio\Operacoes\Operacao;

/**
 * Junta a base configurada ao path da operação (SPEC-02). Não conhece o Laravel: recebe o
 * array de `config/nfse.php`.
 */
final readonly class ResolvedorDeEndpoint
{
    /**
     * @param  array<array-key, mixed>  $configuracao
     */
    public function __construct(private array $configuracao) {}

    /**
     * @param  array<string, scalar>  $parametros  valores dos `{parametros}` do path
     */
    public function url(
        Operacao $operacao,
        Ambiente $ambiente,
        string $geracao,
        array $parametros = [],
        ?string $emitente = null,
        ?string $municipio = null,
    ): string {
        $base = $this->base($operacao, $ambiente, $geracao, $emitente, $municipio);

        return rtrim($base, '/') . $this->preencher($operacao, $parametros);
    }

    public function base(
        Operacao $operacao,
        Ambiente $ambiente,
        string $geracao,
        ?string $emitente = null,
        ?string $municipio = null,
    ): string {
        $sistema = $operacao->sistema()->value;

        $fontes = [];
        if ($emitente !== null) {
            $fontes[] = $this->secao(['sobreposicoes', 'emitentes', $emitente]);
        }
        if ($municipio !== null) {
            $fontes[] = $this->secao(['sobreposicoes', 'municipios', $municipio]);
        }
        $fontes[] = $this->secao(['sistemas']);

        foreach ($fontes as $fonte) {
            $base = $this->procurar($fonte, $sistema, $geracao, $ambiente);
            if ($base !== null) {
                return $base;
            }
        }

        $chave = "nfse.sistemas.{$sistema}.{$geracao}.{$ambiente->value}";

        throw new EndpointIndisponivel(
            "Sem endpoint para {$operacao->value} em {$ambiente->value}/{$geracao}. Preencha a configuração '{$chave}'.",
            ['operacao' => $operacao->value, 'chave' => $chave],
        );
    }

    /**
     * @param  array<array-key, mixed>  $fonte
     */
    private function procurar(array $fonte, string $sistema, string $geracao, Ambiente $ambiente): ?string
    {
        $doSistema = $fonte[$sistema] ?? null;
        if (! is_array($doSistema)) {
            return null;
        }

        // Sistema sem a geração pedida usa a v1 (só Sefin e ADN têm v2).
        $daGeracao = $doSistema[$geracao] ?? ($geracao !== 'v1' && ! array_key_exists($geracao, $doSistema) ? ($doSistema['v1'] ?? null) : null);
        if (! is_array($daGeracao)) {
            return null;
        }

        $base = $daGeracao[$ambiente->value] ?? null;

        return is_string($base) && $base !== '' ? $base : null;
    }

    /**
     * @param  array<string, scalar>  $parametros
     */
    private function preencher(Operacao $operacao, array $parametros): string
    {
        $esperados = $operacao->parametrosDoPath();
        $faltam = array_diff($esperados, array_keys($parametros));
        if ($faltam !== []) {
            throw new ErroDeValidacao(
                "Faltam parâmetros para {$operacao->value}: " . implode(', ', $faltam) . '.',
            );
        }

        return (string) preg_replace_callback(
            '/\{([^}]+)\}/',
            static fn(array $m): string => rawurlencode((string) $parametros[$m[1]]),
            $operacao->path(),
        );
    }

    /**
     * @param  list<string>  $caminho
     * @return array<array-key, mixed>
     */
    private function secao(array $caminho): array
    {
        $atual = $this->configuracao;
        foreach ($caminho as $chave) {
            $proximo = $atual[$chave] ?? null;
            if (! is_array($proximo)) {
                return [];
            }
            $atual = $proximo;
        }

        return $atual;
    }
}
