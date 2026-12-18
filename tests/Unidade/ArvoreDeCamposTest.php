<?php

declare(strict_types=1);

namespace Andmarruda\NfseNacional\Tests\Unidade;

use Andmarruda\NfseNacional\Dominio\Leiaute\ArvoreDeCampos;
use Andmarruda\NfseNacional\Dominio\Leiaute\MoverCampo;
use PHPUnit\Framework\TestCase;

final class ArvoreDeCamposTest extends TestCase
{
    public function test_imutavel_e_obter(): void
    {
        $a = ArvoreDeCampos::vazia();
        $b = $a->com('x.y', 'v')->com('x.@id', 7);

        $this->assertTrue($a->estaVazia());
        $this->assertSame('v', $b->obterTexto('x.y'));
        $this->assertSame('7', $b->obterTexto('x.@id'));
        $this->assertNull($b->obter('x.z'));
        $this->assertTrue($b->tem('x.y'));
        $this->assertFalse($b->sem('x.y')->tem('x.y'));
    }

    public function test_grupos_repetidos_e_indices(): void
    {
        $a = ArvoreDeCampos::de(['g[0].a' => '1', 'g[1].a' => '2', 'g[1].b' => '3']);

        $this->assertSame([0, 1], $a->indices('g'));
        $this->assertSame('2', $a->obterTexto('g[1].a'));
    }

    public function test_caminhos_validos(): void
    {
        $this->assertTrue(ArvoreDeCampos::caminhoValido('a.b[0].@c'));
        $this->assertFalse(ArvoreDeCampos::caminhoValido(''));
        $this->assertFalse(ArvoreDeCampos::caminhoValido('a..b'));
        $this->assertFalse(ArvoreDeCampos::caminhoValido('@a.b'));
        $this->assertFalse(ArvoreDeCampos::caminhoValido('a b'));
    }

    public function test_mover_preserva_filhos_e_reverter_volta(): void
    {
        $a = ArvoreDeCampos::de(['a.b.c' => '1', 'a.b.d[0]' => '2', 'a.bb' => '3']);
        $mover = new MoverCampo('a.b', 'z.y');
        $movida = $mover->aplicar($a);

        $this->assertEqualsCanonicalizing(['z.y.c', 'z.y.d[0]', 'a.bb'], $movida->caminhos());
        $this->assertEquals($a->todos(), $mover->reverter($movida)->todos());
    }

    public function test_prefixo_dentro_de_e_mesclar(): void
    {
        $a = ArvoreDeCampos::de(['p.a' => '1'])->mesclar(ArvoreDeCampos::de(['q' => '2']));

        $this->assertSame('1', $a->dentroDe('p')->obterTexto('a'));
        $this->assertSame('2', ArvoreDeCampos::de(['q' => '2'])->comPrefixo('r')->obterTexto('r.q'));
        $this->assertCount(2, $a->caminhos());
    }
}
