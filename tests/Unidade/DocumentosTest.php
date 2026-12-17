<?php

declare(strict_types=1);

namespace Andmarruda\NfseNacional\Tests\Unidade;

use Andmarruda\NfseNacional\Dominio\Erros\ErroDeValidacao;
use Andmarruda\NfseNacional\Dominio\Valores\Cnpj;
use Andmarruda\NfseNacional\Dominio\Valores\CodigoMunicipio;
use Andmarruda\NfseNacional\Dominio\Valores\Competencia;
use Andmarruda\NfseNacional\Dominio\Valores\Cpf;
use Andmarruda\NfseNacional\Dominio\Valores\Inscricao;
use DateTimeImmutable;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class DocumentosTest extends TestCase
{
    /**
     * @return array<string, array{string, bool}>
     */
    public static function cnpjs(): array
    {
        return [
            'numerico valido' => ['11.222.333/0001-81', false],
            'numerico sem mascara' => ['11222333000181', false],
            // Exemplo oficial da nota técnica do CNPJ alfanumérico (Receita Federal, 2024): 12.ABC.345/01DE-35.
            'alfanumerico oficial' => ['12.ABC.345/01DE-35', true],
            'alfanumerico minusculo' => ['12abc34501de35', true],
        ];
    }

    #[DataProvider('cnpjs')]
    public function test_cnpj_valido(string $texto, bool $alfanumerico): void
    {
        $cnpj = Cnpj::de($texto);

        $this->assertSame($alfanumerico, $cnpj->ehAlfanumerico());
        $this->assertSame(14, strlen($cnpj->numero()));
        $this->assertTrue(Cnpj::ehValido($texto));
    }

    /**
     * @return array<string, array{string}>
     */
    public static function cnpjsInvalidos(): array
    {
        return [
            'dv errado' => ['11222333000182'],
            'dv alfanumerico errado' => ['12ABC34501DE36'],
            'curto' => ['1122233300018'],
            'longo' => ['112223330001811'],
            'letra no dv' => ['12ABC34501DEA5'],
            'simbolo' => ['12ABC34501D!35'],
            'repetido' => ['00000000000000'],
            'vazio' => [''],
        ];
    }

    #[DataProvider('cnpjsInvalidos')]
    public function test_cnpj_invalido(string $texto): void
    {
        $this->assertFalse(Cnpj::ehValido($texto));

        $this->expectException(ErroDeValidacao::class);
        Cnpj::de($texto);
    }

    public function test_cnpj_raiz_formato_e_filial(): void
    {
        $matriz = Cnpj::de('11222333000181');
        $filial = Cnpj::de('11222333000262');

        $this->assertSame('11222333', $matriz->raiz());
        $this->assertSame('11.222.333/0001-81', $matriz->formatado());
        $this->assertTrue($matriz->mesmaRaiz($filial));
        $this->assertFalse($matriz->igual($filial));
        $this->assertSame('12.ABC.345/01DE-35', Cnpj::de('12ABC34501DE35')->formatado());
    }

    public function test_calculo_de_dv(): void
    {
        $this->assertSame('81', Cnpj::calcularDv('112223330001'));
        $this->assertSame('35', Cnpj::calcularDv('12ABC34501DE'));
    }

    /**
     * @return array<string, array{string, bool}>
     */
    public static function cpfs(): array
    {
        return [
            'valido' => ['529.982.247-25', true],
            'valido sem mascara' => ['52998224725', true],
            'dv errado' => ['52998224726', false],
            'repetido' => ['11111111111', false],
            'curto' => ['5299822472', false],
            'letras' => ['5299822472A', false],
            'vazio' => ['', false],
        ];
    }

    #[DataProvider('cpfs')]
    public function test_cpf(string $texto, bool $valido): void
    {
        $this->assertSame($valido, Cpf::ehValido($texto));
        if ($valido) {
            $this->assertSame('529.982.247-25', Cpf::de($texto)->formatado());
        }
    }

    public function test_codigo_de_municipio(): void
    {
        $cod = CodigoMunicipio::de('3511102');

        $this->assertSame('35', $cod->uf());
        $this->assertTrue($cod->dvConfere());
        $this->assertTrue(CodigoMunicipio::de(3550308)->dvConfere());
        $this->assertFalse(CodigoMunicipio::de('3511101')->dvConfere());
        $this->assertTrue($cod->igual(CodigoMunicipio::de(3511102)));
    }

    /**
     * @return list<array{string|int}>
     */
    public static function municipiosInvalidos(): array
    {
        return [['351110'], ['35111022'], ['35A1102'], [''], [-3511102]];
    }

    #[DataProvider('municipiosInvalidos')]
    public function test_codigo_de_municipio_invalido(string|int $codigo): void
    {
        $this->expectException(ErroDeValidacao::class);
        CodigoMunicipio::de($codigo);
    }

    public function test_competencia_de_data(): void
    {
        $c = Competencia::deData('2026-12-17');

        $this->assertSame('2026-12-17', $c->data());
        $this->assertSame('2026-12', $c->anoMes());
        $this->assertTrue($c->temDia());
        $this->assertSame('2026-12-17', (string) $c);
        $this->assertTrue(Competencia::doDia(new DateTimeImmutable('2026-12-17 23:59:59'))->igual($c));
    }

    public function test_competencia_de_ano_mes(): void
    {
        $c = Competencia::deAnoMes('2026-02');

        $this->assertFalse($c->temDia());
        $this->assertSame('2026-02', (string) $c);
        $this->assertSame('2026-02-01', $c->data());
    }

    /**
     * @return list<array{string}>
     */
    public static function competenciasInvalidas(): array
    {
        return [['2026-02-30'], ['2026-13-01'], ['26-01-01'], ['2026-1-1'], [''], ['2026-00']];
    }

    #[DataProvider('competenciasInvalidas')]
    public function test_competencia_invalida(string $texto): void
    {
        $this->expectException(ErroDeValidacao::class);
        str_contains($texto, '-') && strlen($texto) === 7 ? Competencia::deAnoMes($texto) : Competencia::deData($texto);
    }

    public function test_competencia_bissexto(): void
    {
        $this->assertSame('2028-02-29', Competencia::deData('2028-02-29')->data());
    }

    public function test_inscricao_cpf_e_cnpj(): void
    {
        $cpf = Inscricao::de('529.982.247-25');
        $cnpj = Inscricao::de('11.222.333/0001-81');
        $alfa = Inscricao::de('12ABC34501DE35');

        $this->assertTrue($cpf->ehCpf());
        $this->assertSame(1, $cpf->tipo());
        $this->assertSame('00052998224725', $cpf->numero14());
        $this->assertSame(2, $cnpj->tipo());
        $this->assertSame('11222333000181', $cnpj->numero14());
        $this->assertTrue($alfa->ehCnpj());
        $this->assertSame('12ABC34501DE35', $alfa->numero14());
        $this->assertTrue($cpf->igual(Inscricao::doCpf(Cpf::de('52998224725'))));
        $this->assertFalse($cpf->igual($cnpj));
    }

    public function test_inscricao_invalida(): void
    {
        $this->expectException(ErroDeValidacao::class);
        Inscricao::de('123');
    }
}
