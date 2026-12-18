<?php

declare(strict_types=1);

namespace Andmarruda\NfseNacional\Tests\Unidade;

use Andmarruda\NfseNacional\Catalogo;
use Andmarruda\NfseNacional\Dominio\Catalogos\Tabela;
use Andmarruda\NfseNacional\Ferramentas\ImportadorDeCatalogos;
use PHPUnit\Framework\TestCase;

final class CatalogoTest extends TestCase
{
    protected function setUp(): void
    {
        Catalogo::esquecer();
    }

    public function test_municipios_existe_busca_e_codigo(): void
    {
        $municipios = Catalogo::municipios();

        $this->assertTrue($municipios->existe('3543402'));
        $this->assertFalse($municipios->existe('0000000'));
        $this->assertSame('Ribeirão Preto', $municipios->descricao('3543402'));
        $this->assertSame('SP', $municipios->obter('3543402')['uf'] ?? null);
        $this->assertSame('3543402', $municipios->codigoDe('ribeirao preto', ['uf' => 'sp']));
        $this->assertSame(['3543402'], array_column($municipios->buscar('Ribeirão Preto'), 'codigo'));
        $this->assertGreaterThan(5500, $municipios->quantidade());
    }

    public function test_homonimos_se_distinguem_pela_uf(): void
    {
        $municipios = Catalogo::municipios();

        $sp = $municipios->codigoDe('Bom Jesus', ['uf' => 'SC']);
        $rs = $municipios->codigoDe('Bom Jesus', ['uf' => 'RS']);

        $this->assertNotNull($sp);
        $this->assertNotNull($rs);
        $this->assertNotSame($sp, $rs);
    }

    public function test_paises(): void
    {
        $paises = Catalogo::paises();

        $this->assertTrue($paises->existe('US'));
        $this->assertSame('Argentina', $paises->descricao('AR'));
        $this->assertFalse($paises->existe('XX'));
    }

    public function test_servicos_tem_codigo_de_seis_digitos_com_zero_a_esquerda(): void
    {
        $servicos = Catalogo::servicos();

        $this->assertTrue($servicos->existe('010401'));
        $this->assertStringContainsString('programas de computadores', (string) $servicos->descricao('010401'));
        $this->assertNotSame([], $servicos->buscar('desenvolvimento de sistemas'));
        foreach (array_column($servicos->todos(), 'codigo') as $codigo) {
            $this->assertMatchesRegularExpression('/^\d{6}$/', $codigo);
        }
    }

    public function test_nbs_so_tem_codigos_de_nove_digitos(): void
    {
        $nbs = Catalogo::nbs();

        $this->assertGreaterThan(500, $nbs->quantidade());
        foreach (array_column($nbs->todos(), 'codigo') as $codigo) {
            $this->assertMatchesRegularExpression('/^\d{9}$/', $codigo);
        }
        $this->assertTrue($nbs->existe('101011100'));
    }

    public function test_indicadores_de_operacao(): void
    {
        $indicadores = Catalogo::indicadoresDeOperacao();

        $this->assertTrue($indicadores->existe('100301'));
        $this->assertNotNull($indicadores->obter('020101'));
        $this->assertArrayHasKey('local', $indicadores->obter('020101'));
    }

    public function test_rejeicoes_trazem_mensagem_oficial_e_dica_das_armadilhas(): void
    {
        $rejeicoes = Catalogo::rejeicoes();

        $this->assertTrue($rejeicoes->existe('E0625'));
        $this->assertSame('A-19', $rejeicoes->obter('E0625')['armadilha'] ?? null);
        $this->assertNotSame('', $rejeicoes->obter('E0625')['dica'] ?? '');
        $this->assertTrue($rejeicoes->existe('E0121'));
        $this->assertNotNull($rejeicoes->descricao('E0831'));
    }

    public function test_busca_ignora_acento_e_caixa_e_exige_todas_as_palavras(): void
    {
        $tabela = new Tabela(['fonte' => 'x', 'versao' => '1', 'sha256' => 'x'], [
            '1' => ['descricao' => 'Análise e Desenvolvimento de Sistemas'],
            '2' => ['descricao' => 'Programação'],
        ]);

        $this->assertSame(['1'], array_column($tabela->buscar('ANALISE sistemas'), 'codigo'));
        $this->assertSame(['2'], array_column($tabela->buscar('programacao'), 'codigo'));
        $this->assertSame([], $tabela->buscar('analise banana'));
        $this->assertSame([], $tabela->buscar('   '));
        $this->assertCount(1, $tabela->buscar('e', 1));
    }

    public function test_todo_catalogo_declara_fonte_versao_e_hash(): void
    {
        foreach (['municipios', 'paises', 'servicos', 'nbs', 'indicadores_operacao', 'rejeicoes'] as $nome) {
            $arquivo = __DIR__ . "/../../resources/catalogos/{$nome}.php";
            $cabecalho = (string) file_get_contents($arquivo, false, null, 0, 600);

            $this->assertStringContainsString('// Fonte:', $cabecalho, $nome);
            $this->assertStringContainsString('// Versão:', $cabecalho, $nome);
            $this->assertMatchesRegularExpression('/\/\/ SHA-256: [0-9a-f]{64}/', $cabecalho, $nome);
        }
    }

    public function test_importador_e_deterministico_e_reproduz_os_arquivos_versionados(): void
    {
        $raiz = dirname(__DIR__, 2);
        $saida = sys_get_temp_dir() . '/catalogos-' . bin2hex(random_bytes(4));

        try {
            $escritos = (new ImportadorDeCatalogos())->importar($raiz . '/docs/referencia/oficial/anexos', $saida, $raiz . '/docs/pesquisa/armadilhas.md');

            $this->assertCount(6, $escritos);
            foreach ($escritos as $arquivo) {
                $this->assertFileEquals($raiz . '/resources/catalogos/' . basename($arquivo), $arquivo);
            }
        } finally {
            array_map(unlink(...), glob($saida . '/*') ?: []);
            @rmdir($saida);
        }
    }
}
