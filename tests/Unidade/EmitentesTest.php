<?php

declare(strict_types=1);

namespace Andmarruda\NfseNacional\Tests\Unidade;

use Andmarruda\NfseNacional\Dominio\Erros\CertificadoInvalido;
use Andmarruda\NfseNacional\Dominio\Erros\ErroDeConfiguracao;
use Andmarruda\NfseNacional\Infra\Certificado\RepositorioDeEmitentesPorConfiguracao;
use Andmarruda\NfseNacional\Tests\Apoio\CertificadoDeTeste;
use PHPUnit\Framework\TestCase;

final class EmitentesTest extends TestCase
{
    private function repositorio(CertificadoDeTeste $teste, ?string $arquivo = null): RepositorioDeEmitentesPorConfiguracao
    {
        return new RepositorioDeEmitentesPorConfiguracao([
            'padrao' => 'principal',
            'lista' => [
                'principal' => [
                    'certificado' => $arquivo ?? 'base64:' . base64_encode($teste->pfx),
                    'senha' => $teste->senha,
                    'municipio' => '3511102',
                    'padroes' => ['serie' => '1', 'simples_nacional' => null],
                ],
                'filial' => [
                    'certificado' => 'base64:' . base64_encode($teste->pfx),
                    'senha' => $teste->senha,
                ],
            ],
        ]);
    }

    public function test_monta_o_emitente_da_configuracao(): void
    {
        $teste = CertificadoDeTeste::gerar('11222333000181');
        $emitente = $this->repositorio($teste)->padrao();

        $this->assertSame('principal', $emitente->nome);
        $this->assertSame('11222333000181', (string) $emitente->inscricao());
        $this->assertSame('3511102', (string) $emitente->municipio);
        $this->assertSame('1', $emitente->padrao('serie'));
        $this->assertNull($emitente->padrao('inexistente'));
    }

    public function test_le_o_pfx_de_arquivo(): void
    {
        $teste = CertificadoDeTeste::gerar();
        $arquivo = (string) tempnam(sys_get_temp_dir(), 'pfx');
        file_put_contents($arquivo, $teste->pfx);

        try {
            $this->assertSame('11222333000181', (string) $this->repositorio($teste, $arquivo)->obter('principal')->inscricao());
        } finally {
            unlink($arquivo);
        }
    }

    public function test_lista_os_nomes_e_reaproveita_o_emitente(): void
    {
        $repositorio = $this->repositorio(CertificadoDeTeste::gerar());

        $this->assertSame(['principal', 'filial'], $repositorio->nomes());
        $this->assertSame($repositorio->obter('filial'), $repositorio->obter('filial'));
        $this->assertNull($repositorio->obter('filial')->municipio);
    }

    public function test_emitente_inexistente(): void
    {
        $this->expectException(ErroDeConfiguracao::class);
        $this->expectExceptionMessage("nfse.emitentes.lista.nada");
        $this->repositorio(CertificadoDeTeste::gerar())->obter('nada');
    }

    public function test_padrao_nao_definido(): void
    {
        $this->expectException(ErroDeConfiguracao::class);
        (new RepositorioDeEmitentesPorConfiguracao(['lista' => []]))->padrao();
    }

    public function test_arquivo_inexistente(): void
    {
        $this->expectException(CertificadoInvalido::class);
        $this->repositorio(CertificadoDeTeste::gerar(), '/nao/existe.pfx')->obter('principal');
    }

    public function test_base64_invalido(): void
    {
        $repositorio = new RepositorioDeEmitentesPorConfiguracao(['lista' => ['x' => ['certificado' => 'base64:@@@', 'senha' => 'a']]]);

        $this->expectException(CertificadoInvalido::class);
        $repositorio->obter('x');
    }
}
