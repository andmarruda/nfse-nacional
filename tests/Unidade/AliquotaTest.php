<?php

declare(strict_types=1);

namespace Andmarruda\NfseNacional\Tests\Unidade;

use Andmarruda\NfseNacional\Dominio\Erros\ErroDeValidacao;
use Andmarruda\NfseNacional\Dominio\Valores\Aliquota;
use PHPUnit\Framework\TestCase;

final class AliquotaTest extends TestCase
{
    public function test_normaliza_para_duas_casas(): void
    {
        $this->assertSame('5.00', (string) Aliquota::de('5'));
        $this->assertSame('2.50', (string) Aliquota::de('2.5'));
        $this->assertSame('2.35', (string) Aliquota::de('2.345'));
        $this->assertSame('100.00', (string) Aliquota::de('100'));
        $this->assertSame('0.00', (string) Aliquota::de('0'));
    }

    public function test_rejeita_invalidas(): void
    {
        foreach (['', '-1', 'abc', '5,00', '100.01', '1e2'] as $texto) {
            try {
                Aliquota::de($texto);
                $this->fail("Aceitou '{$texto}'.");
            } catch (ErroDeValidacao) {
                $this->addToAssertionCount(1);
            }
        }
    }

    public function test_comparacao_e_formatacao(): void
    {
        $this->assertTrue(Aliquota::de('5')->igual(Aliquota::de('5.00')));
        $this->assertSame(-1, Aliquota::de('2')->comparar(Aliquota::de('3')));
        $this->assertTrue(Aliquota::de('0')->ehZero());
        $this->assertSame('5.0000', Aliquota::de('5')->formatar(4));
    }
}
