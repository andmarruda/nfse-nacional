<?php

declare(strict_types=1);

namespace Andmarruda\NfseNacional\Tests\Unidade;

use Andmarruda\NfseNacional\Dominio\Erros\ErroDeValidacao;
use Andmarruda\NfseNacional\Dominio\Valores\Aliquota;
use Andmarruda\NfseNacional\Dominio\Valores\Dinheiro;
use Brick\Math\RoundingMode;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class DinheiroTest extends TestCase
{
    /**
     * @return array<string, array{string, string}>
     */
    public static function validos(): array
    {
        return [
            'inteiro' => ['1500', '1500.00'],
            'uma casa' => ['1500.5', '1500.50'],
            'duas casas' => ['1500.00', '1500.00'],
            'zero' => ['0', '0.00'],
            'negativo' => ['-10.5', '-10.50'],
            'arredonda meio para cima' => ['0.005', '0.01'],
            'arredonda para baixo' => ['0.004', '0.00'],
            'limite 15 inteiros' => ['999999999999999.99', '999999999999999.99'],
            'zeros a esquerda' => ['007.10', '7.10'],
        ];
    }

    #[DataProvider('validos')]
    public function test_aceita_e_normaliza(string $entrada, string $esperado): void
    {
        $this->assertSame($esperado, (string) Dinheiro::de($entrada));
    }

    /**
     * @return array<string, array{string}>
     */
    public static function invalidos(): array
    {
        return [
            'vazio' => [''],
            'letras' => ['abc'],
            'virgula' => ['10,50'],
            'dois pontos' => ['1.2.3'],
            'notacao cientifica' => ['1e3'],
            'espaco' => [' 10'],
            '16 inteiros' => ['1000000000000000.00'],
        ];
    }

    #[DataProvider('invalidos')]
    public function test_rejeita(string $entrada): void
    {
        $this->expectException(ErroDeValidacao::class);
        Dinheiro::de($entrada);
    }

    public function test_aritmetica_nao_tem_erro_de_ponto_flutuante(): void
    {
        $this->assertSame('0.30', (string) Dinheiro::de('0.10')->mais(Dinheiro::de('0.20')));
        $this->assertSame('0.70', (string) Dinheiro::de('1.00')->menos(Dinheiro::de('0.30')));
    }

    public function test_de_centavos_e_volta(): void
    {
        $this->assertSame('123.45', (string) Dinheiro::deCentavos(12345));
        $this->assertSame('-0.05', (string) Dinheiro::deCentavos(-5));
        $this->assertSame(12345, Dinheiro::de('123.45')->centavos());
    }

    public function test_multiplica_por_aliquota_com_arredondamento(): void
    {
        $this->assertSame('50.00', (string) Dinheiro::de('1000')->vezes(Aliquota::de('5')));
        $this->assertSame('0.03', (string) Dinheiro::de('0.50')->vezes(Aliquota::de('5')));
        $this->assertSame('0.02', (string) Dinheiro::de('0.50')->vezes(Aliquota::de('5'), RoundingMode::Down));
        $this->assertSame('3.01', (string) Dinheiro::de('100.33')->vezes(Aliquota::de('3.00')));
    }

    public function test_comparacao_e_predicados(): void
    {
        $a = Dinheiro::de('10.00');
        $b = Dinheiro::de('10');

        $this->assertTrue($a->igual($b));
        $this->assertSame(-1, $a->comparar(Dinheiro::de('10.01')));
        $this->assertSame(1, $a->comparar(Dinheiro::zero()));
        $this->assertTrue(Dinheiro::zero()->ehZero());
        $this->assertTrue(Dinheiro::de('-1')->ehNegativo());
        $this->assertFalse($a->ehNegativo());
    }

    public function test_formatar_com_outras_casas(): void
    {
        $this->assertSame('1500.00', Dinheiro::de('1500')->formatar());
        $this->assertSame('1500.0000', Dinheiro::de('1500')->formatar(4));
        $this->assertSame('1500', Dinheiro::de('1500')->formatar(0));
    }

    public function test_estouro_na_soma_e_rejeitado(): void
    {
        $this->expectException(ErroDeValidacao::class);
        Dinheiro::de('999999999999999.99')->mais(Dinheiro::de('1'));
    }
}
