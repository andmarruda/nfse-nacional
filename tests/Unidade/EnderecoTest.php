<?php

declare(strict_types=1);

namespace Andmarruda\NfseNacional\Tests\Unidade;

use Andmarruda\NfseNacional\Dominio\Erros\ErroDeValidacao;
use Andmarruda\NfseNacional\Dominio\Valores\Endereco;
use PHPUnit\Framework\TestCase;

final class EnderecoTest extends TestCase
{
    public function test_nacional(): void
    {
        $campos = Endereco::nacional('Rua A', '10', 'Centro', 3550308, '01001-000')->campos('toma');

        $this->assertSame(['toma.end.endNac.cMun', 'toma.end.endNac.CEP', 'toma.end.xLgr', 'toma.end.nro', 'toma.end.xBairro'], array_keys($campos));
        $this->assertSame('01001000', $campos['toma.end.endNac.CEP']);
    }

    public function test_exterior_com_complemento(): void
    {
        $endereco = Endereco::exterior('Main St', '1', 'Downtown', 'us', '10001', 'New York', 'NY', 'Suite 5');

        $this->assertFalse($endereco->ehNacional());
        $this->assertSame('US', $endereco->campos('interm')['interm.end.endExt.cPais']);
        $this->assertSame('Suite 5', $endereco->campos('interm')['interm.end.xCpl']);
    }

    public function test_cep_e_pais_invalidos(): void
    {
        $this->expectException(ErroDeValidacao::class);
        Endereco::nacional('Rua A', '1', 'Centro', '3550308', '123');
    }

    public function test_pais_invalido(): void
    {
        $this->expectException(ErroDeValidacao::class);
        Endereco::exterior('A', '1', 'B', 'USA', '1', 'C', 'D');
    }
}
