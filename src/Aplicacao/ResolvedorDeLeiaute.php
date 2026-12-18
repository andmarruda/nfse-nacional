<?php

declare(strict_types=1);

namespace Andmarruda\NfseNacional\Aplicacao;

use Andmarruda\NfseNacional\Dominio\Contratos\Leiaute;
use Andmarruda\NfseNacional\Dominio\Enums\Ambiente;
use Andmarruda\NfseNacional\Dominio\Erros\ErroDeConfiguracao;
use DateTimeImmutable;
use DateTimeInterface;
use DateTimeZone;

/**
 * Escolhe o leiaute de emissão por ambiente, geração de endpoint e data (SPEC-04, ADR-0004).
 *
 * A tabela vem de `nfse.leiautes`: `'<ambiente>.<geracao>' => [['AAAA-MM-DD', '<versão>'], ...]`.
 * Cada linha vale a partir da data (inclusive, no fuso informado) até a linha seguinte; antes da
 * primeira data vale a primeira linha, para que exista exatamente um leiaute em qualquer data (FF-12).
 */
final class ResolvedorDeLeiaute
{
    /** @var array<string, Leiaute> */
    private array $cache = [];

    /**
     * @param  array<array-key, mixed>  $tabela  `nfse.leiautes`
     * @param  array<string, callable(): Leiaute>  $instalados  versão do leiaute => fábrica
     */
    public function __construct(
        private readonly array $tabela,
        private readonly array $instalados,
        private readonly string $fuso = 'America/Sao_Paulo',
    ) {}

    public function para(Ambiente $ambiente, string $geracao, DateTimeInterface $quando): Leiaute
    {
        return $this->instalado($this->versaoPara($ambiente, $geracao, $quando));
    }

    public function versaoPara(Ambiente $ambiente, string $geracao, DateTimeInterface $quando): string
    {
        $dia = (new DateTimeImmutable('@' . $quando->getTimestamp()))
            ->setTimezone(new DateTimeZone($this->fuso))
            ->format('Y-m-d');

        $escolhida = null;
        foreach ($this->transicoes($ambiente, $geracao) as [$desde, $versao]) {
            $escolhida ??= $versao;
            if ($desde <= $dia) {
                $escolhida = $versao;
            }
        }

        return $escolhida ?? throw new ErroDeConfiguracao('Sem leiaute configurado.');
    }

    /**
     * Versões de leiaute mencionadas na configuração, para diagnóstico e FF-12.
     *
     * @return list<string>
     */
    public function versoesConfiguradas(): array
    {
        $versoes = [];
        foreach (array_keys($this->tabela) as $chave) {
            [$ambiente, $geracao] = $this->partirChave((string) $chave);
            foreach ($this->transicoes($ambiente, $geracao) as [, $versao]) {
                $versoes[$versao] = true;
            }
        }

        return array_map(strval(...), array_keys($versoes));
    }

    /**
     * Todas as combinações `ambiente + geração` configuradas.
     *
     * @return list<array{Ambiente, string}>
     */
    public function combinacoes(): array
    {
        return array_map(fn(string|int $c): array => $this->partirChave((string) $c), array_keys($this->tabela));
    }

    /**
     * @return list<array{string, string}> transições em ordem de data, validadas
     */
    public function transicoes(Ambiente $ambiente, string $geracao): array
    {
        $chave = $ambiente->value . '.' . $geracao;
        $linhas = $this->tabela[$chave] ?? null;

        if (! is_array($linhas) || $linhas === []) {
            throw new ErroDeConfiguracao("Sem leiaute configurado para {$ambiente->value}/{$geracao}. Preencha 'nfse.leiautes.{$chave}'.");
        }

        $transicoes = [];
        $anterior = null;
        foreach ($linhas as $linha) {
            if (! is_array($linha) || count($linha) !== 2 || ! isset($linha[0], $linha[1]) || ! is_string($linha[0]) || ! is_string($linha[1])) {
                throw new ErroDeConfiguracao("Linha inválida em 'nfse.leiautes.{$chave}': esperado ['AAAA-MM-DD', 'versão'].");
            }

            $data = DateTimeImmutable::createFromFormat('!Y-m-d', $linha[0]);
            if ($data === false || $data->format('Y-m-d') !== $linha[0]) {
                throw new ErroDeConfiguracao("Data inválida '{$linha[0]}' em 'nfse.leiautes.{$chave}' (use AAAA-MM-DD).");
            }

            if ($anterior !== null && $linha[0] <= $anterior) {
                throw new ErroDeConfiguracao("As datas de 'nfse.leiautes.{$chave}' devem ser estritamente crescentes ({$linha[0]} depois de {$anterior}).");
            }
            $anterior = $linha[0];

            $transicoes[] = [$linha[0], $linha[1]];
        }

        return $transicoes;
    }

    private function instalado(string $versao): Leiaute
    {
        if (isset($this->cache[$versao])) {
            return $this->cache[$versao];
        }

        $fabrica = $this->instalados[$versao] ?? null;
        if ($fabrica === null) {
            throw new ErroDeConfiguracao("O leiaute {$versao} é exigido pela configuração, mas não está instalado nesta versão do pacote. Atualize andmarruda/nfse-nacional.", ['leiaute' => $versao]);
        }

        return $this->cache[$versao] = $fabrica();
    }

    /**
     * @return array{Ambiente, string}
     */
    private function partirChave(string $chave): array
    {
        $posicao = strrpos($chave, '.');
        if ($posicao === false) {
            throw new ErroDeConfiguracao("Chave inválida em 'nfse.leiautes': '{$chave}' (esperado '<ambiente>.<geracao>').");
        }

        return [Ambiente::deTexto(substr($chave, 0, $posicao)), substr($chave, $posicao + 1)];
    }
}
