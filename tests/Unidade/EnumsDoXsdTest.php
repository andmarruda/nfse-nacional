<?php

declare(strict_types=1);

namespace Andmarruda\NfseNacional\Tests\Unidade;

use Andmarruda\NfseNacional\Dominio\Enums\IndicadorDeConsumoPessoal;
use Andmarruda\NfseNacional\Dominio\Enums\IndicadorDeDestinatario;
use Andmarruda\NfseNacional\Dominio\Enums\MotivoEmissaoPorTerceiro;
use Andmarruda\NfseNacional\Dominio\Enums\MotivoNaoNif;
use Andmarruda\NfseNacional\Dominio\Enums\MotivoSubstituicao;
use Andmarruda\NfseNacional\Dominio\Enums\OpcaoSimplesNacional;
use Andmarruda\NfseNacional\Dominio\Enums\RegimeApuracaoSimplesNacional;
use Andmarruda\NfseNacional\Dominio\Enums\RegimeEspecial;
use Andmarruda\NfseNacional\Dominio\Enums\TipoDeEnteGovernamental;
use Andmarruda\NfseNacional\Dominio\Enums\TipoDeOperacaoComEnteGovernamental;
use Andmarruda\NfseNacional\Dominio\Enums\TipoEmitente;
use Andmarruda\NfseNacional\Dominio\Enums\TipoExigibilidadeSuspensa;
use Andmarruda\NfseNacional\Dominio\Enums\TipoImunidade;
use Andmarruda\NfseNacional\Dominio\Enums\TipoRetencaoIssqn;
use Andmarruda\NfseNacional\Dominio\Enums\TipoRetencaoPisCofins;
use Andmarruda\NfseNacional\Dominio\Enums\TributacaoIssqn;
use Andmarruda\NfseNacional\Infra\Leiaute\CarregadorDeMetadados;
use BackedEnum;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Os enums de domínio têm exatamente os códigos das enumerações do XSD, em todos os pacotes
 * que definem o tipo.
 */
final class EnumsDoXsdTest extends TestCase
{
    /**
     * @return iterable<string, array{class-string<BackedEnum>, string}>
     */
    public static function enums(): iterable
    {
        yield 'tpEmit' => [TipoEmitente::class, 'TSEmitenteDPS'];
        yield 'cMotivoEmisTI' => [MotivoEmissaoPorTerceiro::class, 'TSMotivoEmisTI'];
        yield 'subst.cMotivo' => [MotivoSubstituicao::class, 'TSCodJustSubst'];
        yield 'opSimpNac' => [OpcaoSimplesNacional::class, 'TSOpSimpNac'];
        yield 'regApTribSN' => [RegimeApuracaoSimplesNacional::class, 'TSRegimeApuracaoSimpNac'];
        yield 'regEspTrib' => [RegimeEspecial::class, 'TSRegEspTrib'];
        yield 'tribISSQN' => [TributacaoIssqn::class, 'TSTribISSQN'];
        yield 'tpImunidade' => [TipoImunidade::class, 'TSTipoImunidadeISSQN'];
        yield 'tpRetISSQN' => [TipoRetencaoIssqn::class, 'TSTipoRetISSQN'];
        yield 'tpSusp' => [TipoExigibilidadeSuspensa::class, 'TSOpExigSuspensa'];
        yield 'cNaoNIF' => [MotivoNaoNif::class, 'TSCodNaoNIF'];
        yield 'tpRetPisCofins' => [TipoRetencaoPisCofins::class, 'TSTipoRetPISCofins'];
        yield 'indDest' => [IndicadorDeDestinatario::class, 'TSRTCIndDest'];
        yield 'indFinal' => [IndicadorDeConsumoPessoal::class, 'TSRTCIndFinal'];
        yield 'tpOper' => [TipoDeOperacaoComEnteGovernamental::class, 'TSRTCTpOper'];
        yield 'tpEnteGov' => [TipoDeEnteGovernamental::class, 'TSRTCTpEnteGov'];
    }

    /**
     * @param  class-string<BackedEnum>  $classe
     */
    #[DataProvider('enums')]
    public function test_codigos_batem_com_o_xsd(string $classe, string $tipo): void
    {
        $esperados = array_map(static fn(BackedEnum $caso): string => (string) $caso->value, $classe::cases());
        sort($esperados);
        $conferidos = 0;

        foreach (['1.01', '1.01-prodrest-20261124', '1.02-20261208'] as $pacote) {
            $simples = CarregadorDeMetadados::carregar($pacote)->simples($tipo);
            if ($simples === null || $simples['enum'] === null) {
                continue;
            }

            $doXsd = $simples['enum'];
            sort($doXsd);
            $this->assertSame($doXsd, $esperados, "{$tipo} no pacote {$pacote}");
            $conferidos++;
        }

        $this->assertGreaterThan(0, $conferidos, "{$tipo} não foi achado em nenhum pacote");
    }

    /**
     * @param  class-string<BackedEnum>  $classe
     */
    #[DataProvider('enums')]
    public function test_todo_caso_tem_descricao(string $classe, string $tipo): void
    {
        $this->assertNotEmpty($tipo);
        foreach ($classe::cases() as $caso) {
            $this->assertTrue(method_exists($caso, 'descricao'));
            $this->assertNotSame('', $caso->descricao());
        }
    }
}
