<?php

declare(strict_types=1);

namespace Andmarruda\NfseNacional\Dominio\Leiaute;

use Andmarruda\NfseNacional\Dominio\Erros\ErroDeConfiguracao;

/**
 * Metadados gerados do XSD por `tools/gerar-leiaute` (SPEC-04). Só leitura.
 *
 * @phpstan-type Item array<string, mixed>
 */
final class MetadadosDoLeiaute
{
    /**
     * @param  array<string, mixed>  $dados
     */
    public function __construct(private readonly array $dados)
    {
        foreach (['versao', 'pacote', 'namespace', 'raizes', 'tipos', 'simples'] as $chave) {
            if (! array_key_exists($chave, $dados)) {
                throw new ErroDeConfiguracao("Metadados de leiaute sem a chave '{$chave}'.");
            }
        }
    }

    public function versao(): string
    {
        return $this->texto('versao');
    }

    public function pacote(): string
    {
        return $this->texto('pacote');
    }

    public function namespace(): string
    {
        return $this->texto('namespace');
    }

    /**
     * @return array<string, string> elemento raiz => tipo
     */
    public function raizes(): array
    {
        /** @var array<string, string> $raizes */
        $raizes = $this->dados['raizes'];

        return $raizes;
    }

    public function tipoDaRaiz(string $raiz): string
    {
        return $this->raizes()[$raiz] ?? throw new ErroDeConfiguracao("O leiaute {$this->versao()} não tem a raiz '{$raiz}'. Raízes: " . implode(', ', array_keys($this->raizes())) . '.');
    }

    public function ehComplexo(string $tipo): bool
    {
        return isset($this->tipos()[$tipo]);
    }

    /**
     * @return array{elementos: list<array<string, mixed>>, atributos: list<array{nome: string, tipo: string, uso: string}>}
     */
    public function complexo(string $tipo): array
    {
        /** @var array{elementos: list<array<string, mixed>>, atributos: list<array{nome: string, tipo: string, uso: string}>}|null $dados */
        $dados = $this->tipos()[$tipo] ?? null;

        return $dados ?? throw new ErroDeConfiguracao("Tipo complexo '{$tipo}' não existe no leiaute {$this->versao()}.");
    }

    /**
     * @return array{base: string, padroes: list<string>, enum: list<string>|null, min: int|null, max: int|null, tamanho: int|null, espaco: string|null}|null
     */
    public function simples(string $tipo): ?array
    {
        /** @var array{base: string, padroes: list<string>, enum: list<string>|null, min: int|null, max: int|null, tamanho: int|null, espaco: string|null}|null $dados */
        $dados = $this->todosOsSimples()[$tipo] ?? null;

        return $dados;
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    public function tipos(): array
    {
        /** @var array<string, array<string, mixed>> $tipos */
        $tipos = $this->dados['tipos'];

        return $tipos;
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    public function todosOsSimples(): array
    {
        /** @var array<string, array<string, mixed>> $simples */
        $simples = $this->dados['simples'];

        return $simples;
    }

    private function texto(string $chave): string
    {
        $valor = $this->dados[$chave];

        return is_string($valor) ? $valor : throw new ErroDeConfiguracao("Metadado '{$chave}' não é texto.");
    }
}
