<?php

declare(strict_types=1);

namespace Andmarruda\NfseNacional\Dominio\Catalogos;

/**
 * Tabela de domínio oficial (municípios, serviços, NBS…): código → item. Todo item tem
 * `descricao`; alguns trazem campos extras (`uf`, `tipo`, `dica`…). Somente leitura.
 *
 * A tabela embarcada pode estar atrás da oficial: use para autocompletar e melhorar mensagens,
 * não para bloquear um código ausente (SPEC-14).
 */
final readonly class Tabela
{
    /**
     * @param  array{fonte: string, versao: string, sha256: string}  $cabecalho
     * @param  array<array-key, array<string, string>>  $itens  código → item (o PHP converte chaves como "3543402" em int)
     */
    public function __construct(private array $cabecalho, private array $itens) {}

    /**
     * @return array{fonte: string, versao: string, sha256: string}
     */
    public function cabecalho(): array
    {
        return $this->cabecalho;
    }

    public function existe(string $codigo): bool
    {
        return isset($this->itens[$codigo]);
    }

    /**
     * @return array<string, string>|null
     */
    public function obter(string $codigo): ?array
    {
        return $this->itens[$codigo] ?? null;
    }

    public function descricao(string $codigo): ?string
    {
        return $this->itens[$codigo]['descricao'] ?? null;
    }

    /**
     * Procura em todos os campos do item, ignorando maiúsculas e acentos. Todas as palavras do
     * texto precisam aparecer. Cada resultado é o item com o campo extra `codigo`, na ordem da tabela.
     *
     * @return list<array<string, string>>
     */
    public function buscar(string $texto, int $limite = 20): array
    {
        $palavras = array_values(array_filter(explode(' ', self::normalizar($texto)), static fn(string $p): bool => $p !== ''));
        if ($palavras === [] || $limite < 1) {
            return [];
        }

        $achados = [];
        foreach ($this->itens as $codigo => $item) {
            $alvo = self::normalizar($codigo . ' ' . implode(' ', $item));
            foreach ($palavras as $palavra) {
                if (! str_contains($alvo, $palavra)) {
                    continue 2;
                }
            }

            $achados[] = ['codigo' => (string) $codigo] + $item;
            if (count($achados) >= $limite) {
                break;
            }
        }

        return $achados;
    }

    /**
     * Código do item cuja descrição é exatamente `$descricao` (sem distinguir maiúsculas nem
     * acentos); `$filtros` restringe por campos extras (`['uf' => 'SP']`). Devolve o primeiro.
     *
     * @param  array<string, string>  $filtros
     */
    public function codigoDe(string $descricao, array $filtros = []): ?string
    {
        $procurado = self::normalizar($descricao);

        foreach ($this->itens as $codigo => $item) {
            if (self::normalizar($item['descricao'] ?? '') !== $procurado) {
                continue;
            }
            foreach ($filtros as $campo => $valor) {
                if (self::normalizar($item[$campo] ?? '') !== self::normalizar($valor)) {
                    continue 2;
                }
            }

            return (string) $codigo;
        }

        return null;
    }

    /**
     * Todos os itens, cada um com o campo extra `codigo`, na ordem da tabela.
     *
     * @return list<array<string, string>>
     */
    public function todos(): array
    {
        $lista = [];
        foreach ($this->itens as $codigo => $item) {
            $lista[] = ['codigo' => (string) $codigo] + $item;
        }

        return $lista;
    }

    public function quantidade(): int
    {
        return count($this->itens);
    }

    private static function normalizar(string $texto): string
    {
        $semAcento = strtr($texto, [
            'á' => 'a', 'à' => 'a', 'â' => 'a', 'ã' => 'a', 'ä' => 'a', 'Á' => 'a', 'À' => 'a', 'Â' => 'a', 'Ã' => 'a', 'Ä' => 'a',
            'é' => 'e', 'è' => 'e', 'ê' => 'e', 'ë' => 'e', 'É' => 'e', 'È' => 'e', 'Ê' => 'e', 'Ë' => 'e',
            'í' => 'i', 'ì' => 'i', 'î' => 'i', 'ï' => 'i', 'Í' => 'i', 'Ì' => 'i', 'Î' => 'i', 'Ï' => 'i',
            'ó' => 'o', 'ò' => 'o', 'ô' => 'o', 'õ' => 'o', 'ö' => 'o', 'Ó' => 'o', 'Ò' => 'o', 'Ô' => 'o', 'Õ' => 'o', 'Ö' => 'o',
            'ú' => 'u', 'ù' => 'u', 'û' => 'u', 'ü' => 'u', 'Ú' => 'u', 'Ù' => 'u', 'Û' => 'u', 'Ü' => 'u',
            'ç' => 'c', 'Ç' => 'c', 'ñ' => 'n', 'Ñ' => 'n',
        ]);

        return trim(mb_strtolower($semAcento));
    }
}
