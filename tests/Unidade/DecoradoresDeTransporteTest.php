<?php

declare(strict_types=1);

namespace Andmarruda\NfseNacional\Tests\Unidade;

use Andmarruda\NfseNacional\Dominio\Certificado\Certificado;
use Andmarruda\NfseNacional\Dominio\Contratos\Despachante;
use Andmarruda\NfseNacional\Dominio\Enums\MetodoHttp;
use Andmarruda\NfseNacional\Dominio\Erros\FalhaDeTransporte;
use Andmarruda\NfseNacional\Dominio\Erros\LimiteDeRequisicoes;
use Andmarruda\NfseNacional\Dominio\Operacoes\Operacao;
use Andmarruda\NfseNacional\Dominio\Transporte\Requisicao;
use Andmarruda\NfseNacional\Dominio\Transporte\RequisicaoEnviada;
use Andmarruda\NfseNacional\Dominio\Transporte\Resposta;
use Andmarruda\NfseNacional\Infra\Http\ArmazenamentoDeTaxaEmMemoria;
use Andmarruda\NfseNacional\Infra\Http\ComEventos;
use Andmarruda\NfseNacional\Infra\Http\ComLimiteDeTaxa;
use Andmarruda\NfseNacional\Infra\Http\ComNovaTentativa;
use Andmarruda\NfseNacional\Laravel\ArmazenamentoDeTaxaEmCache;
use Andmarruda\NfseNacional\Tests\Apoio\CertificadoDeTeste;
use Andmarruda\NfseNacional\Tests\Apoio\RelogioFalso;
use Andmarruda\NfseNacional\Tests\Apoio\TransporteFalso;
use Illuminate\Cache\ArrayStore;
use Illuminate\Cache\Repository;
use PHPUnit\Framework\TestCase;

final class DecoradoresDeTransporteTest extends TestCase
{
    private Certificado $certificado;

    protected function setUp(): void
    {
        $teste = CertificadoDeTeste::gerar();
        $this->certificado = Certificado::dePfx($teste->pfx, $teste->senha);
    }

    private function get(string $url = 'https://sefin.exemplo.invalid/x'): Requisicao
    {
        return new Requisicao(MetodoHttp::Get, $url, correlacao: 'c1');
    }

    private function post(): Requisicao
    {
        return new Requisicao(MetodoHttp::Post, 'https://sefin.exemplo.invalid/nfse', corpo: '{}', operacao: Operacao::SefinEmitir, correlacao: 'c1');
    }

    public function test_get_repete_em_falha_repetivel_com_espera_crescente(): void
    {
        $relogio = new RelogioFalso();
        $falso = new TransporteFalso([
            new FalhaDeTransporte('503', true, 503),
            new FalhaDeTransporte('502', true, 502),
            new Resposta(200, [], '{}'),
        ]);

        $resposta = (new ComNovaTentativa($falso, $relogio, tentativas: 3, esperaInicialMs: 100))->enviar($this->get(), $this->certificado);

        $this->assertSame(200, $resposta->status);
        $this->assertSame(3, $falso->chamadas);
        $this->assertSame([100, 200], $relogio->esperas);
    }

    public function test_respeita_o_maximo_de_tentativas(): void
    {
        $falso = new TransporteFalso([new FalhaDeTransporte('a', true, 503), new FalhaDeTransporte('b', true, 503), new FalhaDeTransporte('c', true, 503)]);

        $this->expectException(FalhaDeTransporte::class);
        try {
            (new ComNovaTentativa($falso, new RelogioFalso(), tentativas: 2))->enviar($this->get(), $this->certificado);
        } finally {
            $this->assertSame(2, $falso->chamadas);
        }
    }

    public function test_post_nunca_e_repetido_nem_com_falha_marcada_como_repetivel(): void
    {
        $falso = new TransporteFalso([new FalhaDeTransporte('rede', true), new Resposta(200)]);

        try {
            (new ComNovaTentativa($falso, new RelogioFalso(), tentativas: 5))->enviar($this->post(), $this->certificado);
            $this->fail('Deveria lançar.');
        } catch (FalhaDeTransporte) {
            $this->assertSame(1, $falso->chamadas);
        }
    }

    public function test_falha_nao_repetivel_e_429_nao_sao_repetidos(): void
    {
        $falso = new TransporteFalso([new FalhaDeTransporte('500', false, 500)]);
        try {
            (new ComNovaTentativa($falso, new RelogioFalso(), tentativas: 5))->enviar($this->get(), $this->certificado);
            $this->fail('Deveria lançar.');
        } catch (FalhaDeTransporte) {
            $this->assertSame(1, $falso->chamadas);
        }

        $falso = new TransporteFalso([new LimiteDeRequisicoes('429', 3)]);
        try {
            (new ComNovaTentativa($falso, new RelogioFalso(), tentativas: 5))->enviar($this->get(), $this->certificado);
            $this->fail('Deveria lançar.');
        } catch (LimiteDeRequisicoes) {
            $this->assertSame(1, $falso->chamadas);
        }
    }

    public function test_operacao_post_do_catalogo_nao_e_repetida_mesmo_sem_metodo(): void
    {
        $this->assertFalse($this->post()->seguroRepetir());
        $this->assertTrue($this->get()->seguroRepetir());
        $consulta = new Requisicao(MetodoHttp::Get, 'https://x.invalid/', operacao: Operacao::SefinConsultarNfse);
        $this->assertTrue($consulta->seguroRepetir());
    }

    public function test_limite_de_taxa_espera_o_intervalo_por_host(): void
    {
        $relogio = new RelogioFalso();
        $falso = new TransporteFalso([]);
        $limitado = new ComLimiteDeTaxa($falso, new ArmazenamentoDeTaxaEmMemoria(), $relogio, ['adn' => 6000]);
        $adn = $this->get('https://adn.nfse.gov.br/contribuintes/DFe/1');

        $limitado->enviar($adn, $this->certificado);
        $limitado->enviar($adn, $this->certificado);
        $limitado->enviar($adn, $this->certificado);

        $this->assertSame([6000, 6000], array_values(array_filter($relogio->esperas)));
        $this->assertSame(3, $falso->chamadas);
    }

    public function test_limite_de_taxa_nao_espera_se_o_tempo_ja_passou(): void
    {
        $relogio = new RelogioFalso();
        $limitado = new ComLimiteDeTaxa(new TransporteFalso([]), new ArmazenamentoDeTaxaEmMemoria(), $relogio, ['adn' => 6000]);
        $adn = $this->get('https://adn.producaorestrita.nfse.gov.br/x');

        $limitado->enviar($adn, $this->certificado);
        $relogio->avancar(7000);
        $limitado->enviar($adn, $this->certificado);

        $this->assertSame([0, 0], $relogio->esperas);
    }

    public function test_limite_de_taxa_ignora_hosts_sem_regra(): void
    {
        $relogio = new RelogioFalso();
        $limitado = new ComLimiteDeTaxa(new TransporteFalso([]), new ArmazenamentoDeTaxaEmMemoria(), $relogio, ['adn' => 6000]);

        $limitado->enviar($this->get('https://sefin.nfse.gov.br/a'), $this->certificado);
        $limitado->enviar($this->get('https://sefin.nfse.gov.br/a'), $this->certificado);
        $limitado->enviar($this->get('https://adnfake.exemplo.invalid/a'), $this->certificado);

        $this->assertSame([], $relogio->esperas);
    }

    public function test_armazenamento_em_cache_funciona_entre_instancias(): void
    {
        $cache = new Repository(new ArrayStore());
        $a = new ArmazenamentoDeTaxaEmCache($cache);
        $b = new ArmazenamentoDeTaxaEmCache($cache);

        $this->assertSame(0, $a->reservar('adn', 6000, 1000));
        $this->assertSame(6000, $b->reservar('adn', 6000, 1000));
        $this->assertSame(12_000, $a->reservar('adn', 6000, 1000));
        $this->assertSame(0, $a->reservar('outro', 6000, 1000));
    }

    public function test_evento_em_sucesso_e_em_falha_sem_corpo_por_padrao(): void
    {
        $despachante = new class implements Despachante {
            /** @var list<object> */
            public array $eventos = [];

            public function despachar(object $evento): void
            {
                $this->eventos[] = $evento;
            }
        };
        $falso = new TransporteFalso([new Resposta(200, [], '{"segredo":1}'), new FalhaDeTransporte('x', false, 502)]);
        $transporte = new ComEventos($falso, $despachante, new RelogioFalso());

        $transporte->enviar($this->post(), $this->certificado);
        try {
            $transporte->enviar($this->get(), $this->certificado);
        } catch (FalhaDeTransporte) {
            // esperado
        }

        $this->assertCount(2, $despachante->eventos);
        [$ok, $falha] = $despachante->eventos;
        $this->assertInstanceOf(RequisicaoEnviada::class, $ok);
        $this->assertInstanceOf(RequisicaoEnviada::class, $falha);
        $this->assertSame(['POST', 200, 'c1', null, null], [$ok->metodo, $ok->status, $ok->correlacao, $ok->corpoEnviado, $ok->corpoRecebido]);
        $this->assertSame(['GET', 502, FalhaDeTransporte::class], [$falha->metodo, $falha->status, $falha->erro]);
    }

    public function test_corpo_so_entra_no_evento_quando_configurado(): void
    {
        $despachante = new class implements Despachante {
            public ?object $ultimo = null;

            public function despachar(object $evento): void
            {
                $this->ultimo = $evento;
            }
        };
        $transporte = new ComEventos(new TransporteFalso([new Resposta(200, [], 'resposta')]), $despachante, new RelogioFalso(), registrarCorpo: true);

        $transporte->enviar($this->post(), $this->certificado);

        $this->assertInstanceOf(RequisicaoEnviada::class, $despachante->ultimo);
        $this->assertSame('{}', $despachante->ultimo->corpoEnviado);
        $this->assertSame('resposta', $despachante->ultimo->corpoRecebido);
    }

    public function test_gera_correlacao_quando_nao_vem_na_requisicao(): void
    {
        $falso = new TransporteFalso([]);
        (new ComEventos($falso, new \Andmarruda\NfseNacional\Infra\Http\DespachanteNulo(), new RelogioFalso()))
            ->enviar(new Requisicao(MetodoHttp::Get, 'https://x.invalid/'), $this->certificado);

        $this->assertMatchesRegularExpression('/^[0-9a-f]{16}$/', $falso->recebidas[0]->correlacao);
    }
}
