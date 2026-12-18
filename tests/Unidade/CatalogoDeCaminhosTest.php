<?php

declare(strict_types=1);

namespace Andmarruda\NfseNacional\Tests\Unidade;

use Andmarruda\NfseNacional\Dominio\Leiaute\MetadadosDoLeiaute;
use Andmarruda\NfseNacional\Dps;
use Andmarruda\NfseNacional\Infra\Leiaute\CarregadorDeMetadados;
use Andmarruda\NfseNacional\Infra\Leiaute\CatalogoPadrao;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class CatalogoDeCaminhosTest extends TestCase
{
    /**
     * @return iterable<string, array{string}>
     */
    public static function pacotes(): iterable
    {
        yield '1.01' => ['1.01'];
        yield '1.01-prodrest-20261020' => ['1.01-prodrest-20261020'];
        yield '1.01-prodrest-20261124' => ['1.01-prodrest-20261124'];
        yield '1.02-20261208' => ['1.02-20261208'];
    }

    /**
     * Propriedade: toda folha dos metadados do leiaute é aceita por `campo()`. Percorre os
     * metadados à parte do catálogo (que também os lê), então um erro de leitura de um dos lados aparece.
     * O pacote 1.00 tem outra estrutura de raiz e fica de fora (SPEC-04).
     */
    #[DataProvider('pacotes')]
    public function test_toda_folha_do_leiaute_e_aceita_por_campo(string $pacote): void
    {
        $metadados = CarregadorDeMetadados::carregar($pacote);
        $folhas = [];
        $this->colher($metadados, $metadados->complexo($metadados->tipoDaRaiz('DPS')), '', $folhas);

        $this->assertNotEmpty($folhas);
        $dps = Dps::nova();
        foreach ($folhas as $caminho) {
            $semInterno = (string) preg_replace('/^infDPS\./', '', $caminho);
            if ($semInterno === 'infDPS' || str_starts_with($caminho, '@')) {
                continue;
            }
            $this->assertSame('x', $dps->campo($semInterno, 'x')->obterTexto($semInterno), $caminho);
        }
    }

    public function test_catalogo_reune_caminhos_de_todos_os_leiautes(): void
    {
        $catalogo = CatalogoPadrao::dps();

        $this->assertTrue($catalogo->ehFolha('serv.cServ.cTribNac'));
        $this->assertTrue($catalogo->ehFolha('@Id'));
        $this->assertTrue($catalogo->ehFolha('dest.xNome'), 'só no 1.02');
        $this->assertTrue($catalogo->ehFolha('IBSCBS.dest.xNome'), 'só no 1.01');
        $this->assertTrue($catalogo->ehGrupo('serv.cServ'));
        $this->assertFalse($catalogo->ehFolha('serv.cServ'));
        $this->assertFalse($catalogo->ehFolha('nao.existe'));
        $this->assertTrue($catalogo->ehFolha('IBSCBS.imovel.gUnidImob[3].cCIB'));
    }

    public function test_sugestoes(): void
    {
        $catalogo = CatalogoPadrao::dps();

        $this->assertContains('serv.cServ.cTribNac', $catalogo->sugerir('serv.cServ.ctribnac'));
        $this->assertContains('prest.regTrib.opSimpNac', $catalogo->sugerir('regTrib.opSimpNac'));
        $this->assertSame([], $catalogo->sugerir('zzzzzzzzzzzzzzzzzzzzzzzzzzzz.qqqqqqqqqqqqqqqqqqqqqqq'));
    }

    public function test_folhas_em_ordem_alfabetica_sem_duplicatas(): void
    {
        $folhas = CatalogoPadrao::dps()->folhas();
        $ordenadas = $folhas;
        sort($ordenadas);

        $this->assertSame($ordenadas, $folhas);
        $this->assertSame($folhas, array_values(array_unique($folhas)));
    }

    /**
     * @param  array{elementos: list<array<string, mixed>>, atributos: list<array{nome: string, tipo: string, uso: string}>}  $tipo
     * @param  list<string>  $saida
     */
    private function colher(MetadadosDoLeiaute $m, array $tipo, string $prefixo, array &$saida): void
    {
        foreach ($tipo['atributos'] as $atributo) {
            $saida[] = ($prefixo === '' ? '' : $prefixo . '.') . '@' . $atributo['nome'];
        }
        $this->colherItens($m, $tipo['elementos'], $prefixo, $saida);
    }

    /**
     * @param  list<array<string, mixed>>  $itens
     * @param  list<string>  $saida
     */
    private function colherItens(MetadadosDoLeiaute $m, array $itens, string $prefixo, array &$saida): void
    {
        foreach ($itens as $item) {
            foreach (['sequencia' => 'itens', 'escolha' => 'opcoes'] as $grupo => $chave) {
                if (isset($item[$grupo]) && is_array($item[$grupo])) {
                    /** @var list<array<string, mixed>> $filhos */
                    $filhos = $item[$grupo][$chave];
                    $this->colherItens($m, $filhos, $prefixo, $saida);

                    continue 2;
                }
            }

            if (isset($item['ref']) || ! is_string($item['nome'] ?? null) || ! is_string($item['tipo'] ?? null)) {
                continue;
            }

            $caminho = $prefixo === '' ? $item['nome'] : $prefixo . '.' . $item['nome'];
            if ($m->ehComplexo($item['tipo'])) {
                $this->colher($m, $m->complexo($item['tipo']), $caminho, $saida);
            } else {
                $saida[] = $caminho;
            }
        }
    }
}
