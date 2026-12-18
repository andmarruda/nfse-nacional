<?php

declare(strict_types=1);

namespace Andmarruda\NfseNacional\Tests\Unidade;

use Andmarruda\NfseNacional\Aplicacao\ResolvedorDeLeiaute;
use Andmarruda\NfseNacional\Dominio\Enums\Ambiente;
use Andmarruda\NfseNacional\Dominio\Erros\ErroDeConfiguracao;
use Andmarruda\NfseNacional\Infra\Leiaute\LeiautesInstalados;
use DateTimeImmutable;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class ResolvedorDeLeiauteTest extends TestCase
{
    private function resolvedor(): ResolvedorDeLeiaute
    {
        /** @var array<string, mixed> $config */
        $config = require __DIR__ . '/../../config/nfse.php';
        /** @var array<array-key, mixed> $tabela */
        $tabela = $config['leiautes'];

        return new ResolvedorDeLeiaute($tabela, LeiautesInstalados::fabricas());
    }

    /** Tabela com troca de leiaute, para testar as bordas. */
    private function comTroca(): ResolvedorDeLeiaute
    {
        return new ResolvedorDeLeiaute(
            ['producao.v1' => [['2026-01-01', '1.01'], ['2026-12-08', '1.02']]],
            LeiautesInstalados::fabricas(),
        );
    }

    /**
     * @return iterable<string, array{string, string}>
     */
    public static function bordas(): iterable
    {
        yield 'véspera 23:59:59' => ['2026-12-07 23:59:59', '1.01'];
        yield 'dia 00:00:00' => ['2026-12-08 00:00:00', '1.02'];
        yield 'dia seguinte' => ['2026-12-09 12:00:00', '1.02'];
        yield 'antes da primeira linha vale a primeira' => ['2020-01-01 00:00:00', '1.01'];
        yield 'primeiro dia exato' => ['2026-01-01 00:00:00', '1.01'];
    }

    #[DataProvider('bordas')]
    public function test_datas_de_borda(string $quando, string $esperado): void
    {
        $versao = $this->comTroca()->versaoPara(Ambiente::Producao, 'v1', new DateTimeImmutable($quando, new \DateTimeZone('America/Sao_Paulo')));

        $this->assertSame($esperado, $versao);
    }

    public function test_usa_o_fuso_do_brasil_e_nao_o_do_objeto(): void
    {
        // 2026-12-08 01:00 UTC ainda é 07/12 22:00 em São Paulo.
        $utc = new DateTimeImmutable('2026-12-08 01:00:00', new \DateTimeZone('UTC'));

        $this->assertSame('1.01', $this->comTroca()->versaoPara(Ambiente::Producao, 'v1', $utc));
    }

    public function test_configuracao_padrao(): void
    {
        $r = $this->resolvedor();
        $hoje = new DateTimeImmutable('2026-06-01');

        $this->assertSame('1.01', $r->versaoPara(Ambiente::Producao, 'v1', $hoje));
        $this->assertSame('1.01', $r->versaoPara(Ambiente::ProducaoRestrita, 'v1', $hoje));
        $this->assertSame('1.02', $r->versaoPara(Ambiente::Producao, 'v2', new DateTimeImmutable('2026-12-08')));
        $this->assertSame('1.02', $r->versaoPara(Ambiente::ProducaoRestrita, 'v2', new DateTimeImmutable('2026-12-07')));
    }

    public function test_devolve_o_leiaute_instalado(): void
    {
        $leiaute = $this->resolvedor()->para(Ambiente::Producao, 'v1', new DateTimeImmutable('2026-06-01'));

        $this->assertSame('1.01', $leiaute->versao());
    }

    public function test_leiaute_nao_instalado_pede_atualizacao_do_pacote(): void
    {
        $resolvedor = new ResolvedorDeLeiaute(['producao.v2' => [['2027-01-01', '9.99']]], LeiautesInstalados::fabricas());

        $this->expectException(ErroDeConfiguracao::class);
        $this->expectExceptionMessage('Atualize');
        $resolvedor->para(Ambiente::Producao, 'v2', new DateTimeImmutable('2027-02-01'));

    }

    public function test_combinacao_sem_configuracao(): void
    {
        $resolvedor = new ResolvedorDeLeiaute([], []);

        $this->expectException(ErroDeConfiguracao::class);
        $this->expectExceptionMessage('nfse.leiautes.producao.v1');
        $resolvedor->para(Ambiente::Producao, 'v1', new DateTimeImmutable('2026-06-01'));
    }

    /**
     * @return iterable<string, array{array<array-key, mixed>}>
     */
    public static function tabelasInvalidas(): iterable
    {
        yield 'datas fora de ordem' => [['producao.v1' => [['2026-12-08', '1.02'], ['2026-01-01', '1.01']]]];
        yield 'data repetida' => [['producao.v1' => [['2026-01-01', '1.01'], ['2026-01-01', '1.02']]]];
        yield 'data inválida' => [['producao.v1' => [['2026-02-30', '1.01']]]];
        yield 'formato errado' => [['producao.v1' => [['01/01/2026', '1.01']]]];
        yield 'linha malformada' => [['producao.v1' => [['2026-01-01']]]];
        yield 'vazia' => [['producao.v1' => []]];
    }

    /**
     * @param  array<array-key, mixed>  $tabela
     */
    #[DataProvider('tabelasInvalidas')]
    public function test_configuracao_invalida_e_recusada(array $tabela): void
    {
        $this->expectException(ErroDeConfiguracao::class);
        (new ResolvedorDeLeiaute($tabela, LeiautesInstalados::fabricas()))->versaoPara(Ambiente::Producao, 'v1', new DateTimeImmutable('2026-06-01'));
    }
}
