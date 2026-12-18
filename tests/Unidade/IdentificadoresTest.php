<?php

declare(strict_types=1);

namespace Andmarruda\NfseNacional\Tests\Unidade;

use Andmarruda\NfseNacional\Dominio\Enums\FormacaoDaChave;
use Andmarruda\NfseNacional\Dominio\Erros\ErroDeValidacao;
use Andmarruda\NfseNacional\Dominio\Valores\ChaveAcesso;
use Andmarruda\NfseNacional\Dominio\Valores\CodigoMunicipio;
use Andmarruda\NfseNacional\Dominio\Valores\IdDps;
use Andmarruda\NfseNacional\Dominio\Valores\IdEvento;
use Andmarruda\NfseNacional\Dominio\Valores\IdNfse;
use Andmarruda\NfseNacional\Dominio\Valores\IdPedidoEvento;
use Andmarruda\NfseNacional\Dominio\Valores\Inscricao;
use Andmarruda\NfseNacional\Dominio\Valores\Nsu;
use Andmarruda\NfseNacional\Infra\Leiaute\CarregadorDeMetadados;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class IdentificadoresTest extends TestCase
{
    private const CHAVE_101 = '35111022' . '1' . '11222333000181' . '0000000000123' . '2612' . '123456789' . '7';

    private const CHAVE_102 = '3511102' . '2' . '2' . '12ABC34501DE35' . '0000000000123' . '2612' . '00900' . 'A1B2' . '7';

    public function test_id_dps_montagem_com_zeros_e_decomposicao(): void
    {
        $id = IdDps::montar(CodigoMunicipio::de('3511102'), Inscricao::de('11.222.333/0001-81'), 900, 1);

        $this->assertSame('DPS351110221122233300018100900000000000000001', $id->valor());
        $this->assertSame(45, strlen($id->valor()));
        $this->assertSame('3511102', $id->municipio()->codigo());
        $this->assertSame('2', $id->tipoDeInscricao());
        $this->assertSame('11222333000181', $id->inscricao14());
        $this->assertSame('900', $id->serie());
        $this->assertSame('1', $id->numero());
        $this->assertSame('11222333000181', (string) $id->inscricao());
        $this->assertTrue(IdDps::de($id->valor())->igual($id));
    }

    public function test_id_dps_cpf_com_zeros_a_esquerda(): void
    {
        $id = IdDps::montar(CodigoMunicipio::de('3511102'), Inscricao::de('529.982.247-25'), '00001', '123456789012345');

        $this->assertSame('DPS3511102100052998224725' . '00001' . '123456789012345', $id->valor());
        $this->assertSame('1', $id->serie());
        $this->assertSame('123456789012345', $id->numero());
        $this->assertSame('52998224725', (string) $id->inscricao());
    }

    public function test_id_dps_com_cnpj_alfanumerico(): void
    {
        $id = IdDps::montar(CodigoMunicipio::de('3550308'), Inscricao::de('12ABC34501DE35'), 1, 99);

        $this->assertSame('DPS35503082' . '12ABC34501DE35' . '00001' . '000000000000099', $id->valor());
        $this->assertSame('12ABC34501DE35', $id->inscricao14());
        $this->assertTrue(IdDps::ehValido($id->valor()));
    }

    /**
     * @return iterable<string, array{string|int, string|int}>
     */
    public static function serieENumeroInvalidos(): iterable
    {
        yield 'série 6 dígitos' => ['123456', 1];
        yield 'série vazia' => ['', 1];
        yield 'série com letra' => ['A1', 1];
        yield 'série negativa' => [-1, 1];
        yield 'número zero' => [1, 0];
        yield 'número com zero à esquerda' => [1, '01'];
        yield 'número 16 dígitos' => [1, '1234567890123456'];
    }

    #[DataProvider('serieENumeroInvalidos')]
    public function test_id_dps_rejeita_serie_ou_numero_invalidos(string|int $serie, string|int $numero): void
    {
        $this->expectException(ErroDeValidacao::class);
        IdDps::montar(CodigoMunicipio::de('3511102'), Inscricao::de('11222333000181'), $serie, $numero);
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function idsDeDpsInvalidos(): iterable
    {
        yield 'sem prefixo' => ['351110221122233300018100900000000000000001'];
        yield 'prefixo minúsculo' => ['dps351110221122233300018100900000000000000001'];
        yield '44 posições' => ['DPS35111022112223330001810090000000000000001'];
        yield '46 posições' => ['DPS3511102211222333000181009000000000000000001'];
        yield 'tipo 3' => ['DPS351110231122233300018100900000000000000001'];
        yield 'letra no CPF' => ['DPS35111021A0000000000000' . '00900' . '000000000000001'];
        yield 'CPF sem zeros à esquerda' => ['DPS35111021' . '11222333000181' . '00900' . '000000000000001'];
        yield 'número zerado' => ['DPS35111022' . '11222333000181' . '00900' . '000000000000000'];
        yield 'vazio' => [''];
    }

    #[DataProvider('idsDeDpsInvalidos')]
    public function test_id_dps_rejeita_formatos_invalidos(string $texto): void
    {
        $this->assertFalse(IdDps::ehValido($texto));
        $this->expectException(ErroDeValidacao::class);
        IdDps::de($texto);
    }

    public function test_chave_aceita_50_alfanumericos_maiusculos(): void
    {
        $this->assertSame(50, strlen(self::CHAVE_101));
        $this->assertSame(50, strlen(self::CHAVE_102));
        $this->assertSame(self::CHAVE_102, ChaveAcesso::de(self::CHAVE_102)->valor());
        $this->assertSame(self::CHAVE_101, (string) ChaveAcesso::de(self::CHAVE_101));
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function chavesInvalidas(): iterable
    {
        yield '49' => [substr(self::CHAVE_101, 0, 49)];
        yield '51' => [self::CHAVE_101 . '0'];
        yield 'minúscula' => [strtolower(self::CHAVE_102)];
        yield 'símbolo' => ['-' . substr(self::CHAVE_101, 1)];
        yield 'espaço' => [' ' . substr(self::CHAVE_101, 1)];
        yield 'quebra de linha final' => [substr(self::CHAVE_101, 0, 49) . "\n"];
        yield 'vazia' => [''];
    }

    #[DataProvider('chavesInvalidas')]
    public function test_chave_rejeita_formatos_invalidos(string $texto): void
    {
        $this->assertFalse(ChaveAcesso::ehValida($texto));
        $this->expectException(ErroDeValidacao::class);
        ChaveAcesso::de($texto);
    }

    public function test_decomposicao_da_chave_1_01(): void
    {
        $parte = ChaveAcesso::de(self::CHAVE_101)->decompor(FormacaoDaChave::V101);

        $this->assertSame('3511102', $parte->municipio()->codigo());
        $this->assertSame('2', $parte->ambienteGerador());
        $this->assertSame('1', $parte->tipoDeInscricao());
        $this->assertSame('11222333000181', $parte->inscricao14());
        $this->assertSame('0000000000123', $parte->numero());
        $this->assertSame('2612', $parte->anoMes());
        $this->assertNull($parte->serieDps());
        $this->assertSame('123456789', $parte->codigoAleatorio());
        $this->assertSame('7', $parte->dv());
    }

    public function test_decomposicao_da_chave_1_02(): void
    {
        $parte = ChaveAcesso::de(self::CHAVE_102)->decompor(FormacaoDaChave::V102);

        $this->assertSame('2', $parte->tipoDeInscricao());
        $this->assertSame('12ABC34501DE35', $parte->inscricao14());
        $this->assertSame('12ABC34501DE35', (string) $parte->inscricao());
        $this->assertSame('00900', $parte->serieDps());
        $this->assertSame('A1B2', $parte->codigoAleatorio());
        $this->assertSame('7', $parte->dv());
    }

    public function test_id_nfse(): void
    {
        $id = IdNfse::da(ChaveAcesso::de(self::CHAVE_102));

        $this->assertSame('NFS' . self::CHAVE_102, $id->valor());
        $this->assertSame(53, strlen((string) $id));
        $this->assertTrue(IdNfse::de($id->valor())->chave()->igual($id->chave()));
    }

    public function test_id_nfse_invalido(): void
    {
        $this->expectException(ErroDeValidacao::class);
        IdNfse::de('XXX' . self::CHAVE_102);
    }

    public function test_id_pedido_de_evento(): void
    {
        $id = IdPedidoEvento::montar(ChaveAcesso::de(self::CHAVE_102), '101101');

        $this->assertSame('PRE' . self::CHAVE_102 . '101101', $id->valor());
        $this->assertSame(59, strlen($id->valor()));
        $this->assertSame('101101', IdPedidoEvento::de($id->valor())->tipoDoEvento());
    }

    public function test_id_pedido_de_evento_invalido(): void
    {
        $this->expectException(ErroDeValidacao::class);
        IdPedidoEvento::de('PRE' . self::CHAVE_102 . '10110');
    }

    public function test_id_evento(): void
    {
        $id = IdEvento::montar(ChaveAcesso::de(self::CHAVE_102), '101101', 1);

        $this->assertSame('EVT' . self::CHAVE_102 . '101101' . '001', $id->valor());
        $this->assertSame(62, strlen($id->valor()));
        $this->assertSame('001', $id->sequencia());
        $this->assertSame('001', IdEvento::de($id->valor())->sequencia());
    }

    public function test_id_evento_invalido(): void
    {
        $this->expectException(ErroDeValidacao::class);
        IdEvento::montar(ChaveAcesso::de(self::CHAVE_102), '101101', 1000);
    }

    public function test_nsu(): void
    {
        $this->assertSame(0, Nsu::inicial()->valor());
        $this->assertSame(11, Nsu::de('10')->proximo()->valor());
        $this->assertSame('42', (string) Nsu::de(42));
        $this->assertTrue(Nsu::de(2)->ehMaiorQue(Nsu::de(1)));
        $this->assertSame(123456789012345, Nsu::de('123456789012345')->valor());
    }

    /**
     * @return iterable<string, array{string|int}>
     */
    public static function nsusInvalidos(): iterable
    {
        yield 'negativo' => [-1];
        yield 'texto' => ['abc'];
        yield 'vazio' => [''];
        yield 'com sinal' => ['-5'];
        yield 'com espaço' => [' 5'];
        yield '19 dígitos' => ['1234567890123456789'];
    }

    #[DataProvider('nsusInvalidos')]
    public function test_nsu_invalido(string|int $valor): void
    {
        $this->expectException(ErroDeValidacao::class);
        Nsu::de($valor);
    }

    /**
     * Os padrões dos tipos de Id no XSD de cada pacote casam com o que montamos (o tipo acompanha o leiaute).
     * No 1.01 oficial a inscrição é numérica; nos demais pacotes aceita alfanumérico para CNPJ.
     *
     * @return iterable<string, array{string, bool}>
     */
    public static function pacotes(): iterable
    {
        yield '1.01' => ['1.01', false];
        yield '1.01-prodrest-20261020' => ['1.01-prodrest-20261020', false];
        yield '1.01-prodrest-20261124' => ['1.01-prodrest-20261124', true];
        yield '1.02-20261208' => ['1.02-20261208', true];
    }

    #[DataProvider('pacotes')]
    public function test_ids_casam_com_os_padroes_dos_xsd(string $pacote, bool $aceitaAlfanumerico): void
    {
        $metadados = CarregadorDeMetadados::carregar($pacote);
        $chave = ChaveAcesso::de($pacote === '1.02-20261208' ? self::CHAVE_102 : self::CHAVE_101);
        $inscricao = Inscricao::de($aceitaAlfanumerico ? '12ABC34501DE35' : '11222333000181');
        $casos = [
            'TSIdDPS' => IdDps::montar(CodigoMunicipio::de('3511102'), $inscricao, 900, 1)->valor(),
            'TSIdNFSe' => IdNfse::da($chave)->valor(),
            'TSIdPedRegEvt' => IdPedidoEvento::montar($chave, '101101')->valor(),
            'TSIdEvento' => IdEvento::montar($chave, '101101', 1)->valor(),
        ];

        foreach ($casos as $tipo => $valor) {
            $dados = $metadados->simples($tipo);
            $this->assertNotNull($dados, "{$tipo} ausente no pacote {$pacote}");
            $this->assertNotEmpty($dados['padroes'], "{$tipo} sem padrão em {$pacote}");

            $casou = false;
            foreach ($dados['padroes'] as $padrao) {
                $casou = $casou || preg_match('/^(?:' . str_replace('/', '\/', $padrao) . ')$/D', $valor) === 1;
            }

            $this->assertTrue($casou, "{$tipo}: '{$valor}' não casa com o padrão do pacote {$pacote}");
            $max = $dados['max'];
            $this->assertTrue($max === null || strlen($valor) <= $max, "{$tipo}: maior que maxLength em {$pacote}");
        }
    }
}
