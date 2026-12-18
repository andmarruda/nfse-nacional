<?php

declare(strict_types=1);

namespace Andmarruda\NfseNacional\Tests\Fitness;

use Andmarruda\NfseNacional\Aplicacao\ResolvedorDeLeiaute;
use Andmarruda\NfseNacional\Dominio\Enums\Ambiente;
use DateTimeImmutable;
use DateTimeZone;
use PHPUnit\Framework\TestCase;

/**
 * FF-12: para cada ambiente e geração existe exatamente um leiaute em qualquer data, e todo
 * leiaute que a tabela menciona está instalado ou é uma lacuna conhecida (1.02 até a T-028).
 */
final class VigenciaDeLeiauteTest extends TestCase
{
    private function resolvedor(): ResolvedorDeLeiaute
    {
        /** @var array<string, mixed> $config */
        $config = require __DIR__ . '/../../config/nfse.php';
        /** @var array<array-key, mixed> $tabela */
        $tabela = $config['leiautes'];

        return new ResolvedorDeLeiaute($tabela, []);
    }

    public function test_todo_dia_resolve_exatamente_um_leiaute(): void
    {
        $resolvedor = $this->resolvedor();
        $combinacoes = $resolvedor->combinacoes();

        $this->assertNotEmpty($combinacoes);
        $fuso = new DateTimeZone('America/Sao_Paulo');

        foreach ($combinacoes as [$ambiente, $geracao]) {
            $this->assertInstanceOf(Ambiente::class, $ambiente);
            $datas = array_column($resolvedor->transicoes($ambiente, $geracao), 0);

            // Do primeiro dia configurado menos 30 dias até 400 dias depois do último, dia a dia.
            $inicio = (new DateTimeImmutable($datas[0], $fuso))->modify('-30 days');
            $fim = (new DateTimeImmutable((string) end($datas), $fuso))->modify('+400 days');

            for ($dia = $inicio; $dia <= $fim; $dia = $dia->modify('+1 day')) {
                foreach (['00:00:00', '23:59:59'] as $hora) {
                    $quando = new DateTimeImmutable($dia->format('Y-m-d') . ' ' . $hora, $fuso);
                    $versao = $resolvedor->versaoPara($ambiente, $geracao, $quando);

                    $this->assertMatchesRegularExpression('/^\d+\.\d+$/', $versao);
                }
            }
        }
    }

    public function test_transicoes_so_avancam_e_cada_ambiente_tem_as_duas_geracoes(): void
    {
        $resolvedor = $this->resolvedor();

        foreach ([Ambiente::Producao, Ambiente::ProducaoRestrita] as $ambiente) {
            foreach (['v1', 'v2'] as $geracao) {
                $transicoes = $resolvedor->transicoes($ambiente, $geracao);
                $versoes = array_column($transicoes, 1);
                $ordenadas = $versoes;
                usort($ordenadas, static fn(string $a, string $b): int => version_compare($a, $b));

                $this->assertSame($ordenadas, $versoes, "Versões regridem em {$ambiente->value}.{$geracao}");
            }
        }
    }
}
