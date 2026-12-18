<?php

declare(strict_types=1);

namespace Andmarruda\NfseNacional\Tests\Unidade;

use Andmarruda\NfseNacional\Dominio\Enums\MotivoNaoNif;
use Andmarruda\NfseNacional\Dominio\Enums\MotivoSubstituicao;
use Andmarruda\NfseNacional\Dominio\Enums\RegimeApuracaoSimplesNacional;
use Andmarruda\NfseNacional\Dominio\Enums\RegimeEspecial;
use Andmarruda\NfseNacional\Dominio\Enums\TipoEmitente;
use Andmarruda\NfseNacional\Dominio\Enums\TipoExigibilidadeSuspensa;
use Andmarruda\NfseNacional\Dominio\Enums\TipoImunidade;
use Andmarruda\NfseNacional\Dominio\Enums\TipoRetencaoIssqn;
use Andmarruda\NfseNacional\Dominio\Enums\TipoRetencaoPisCofins;
use Andmarruda\NfseNacional\Dominio\Erros\CampoDesconhecido;
use Andmarruda\NfseNacional\Dominio\Erros\ErroDeValidacao;
use Andmarruda\NfseNacional\Dominio\Valores\Aliquota;
use Andmarruda\NfseNacional\Dominio\Valores\Dinheiro;
use Andmarruda\NfseNacional\Dominio\Valores\Endereco;
use Andmarruda\NfseNacional\Dps;
use Andmarruda\NfseNacional\IbsCbs;
use Andmarruda\NfseNacional\Infra\Leiaute\LeiauteV102;
use Andmarruda\NfseNacional\Infra\Leiaute\ValidadorXsd;
use Andmarruda\NfseNacional\Tests\Apoio\DpsDeTeste;
use PHPUnit\Framework\TestCase;

final class DpsTest extends TestCase
{
    /** Serializa no 1.02, valida no XSD e devolve o XML. */
    private function xml(Dps $dps): string
    {
        $leiaute = LeiauteV102::padrao();
        $xml = $leiaute->serializar('DPS', $dps->paraArvore($leiaute->versao()));
        (new ValidadorXsd())->validar($xml, $leiaute, 'DPS');

        return $xml;
    }

    public function test_base_valida_no_xsd(): void
    {
        $dps = DpsDeTeste::base();
        $dps->validarLocalmente();

        $this->assertStringContainsString('<vServ>1500.00</vServ>', $this->xml($dps));
    }

    public function test_imutavel(): void
    {
        $a = Dps::nova();
        $b = $a->serie(1);

        $this->assertNull($a->obterTexto('serie'));
        $this->assertSame('1', $b->obterTexto('serie'));
    }

    public function test_campo_generico_obter_e_remover(): void
    {
        $dps = DpsDeTeste::base()->campo('serv.cServ.cIntContrib', 'ABC123');

        $this->assertSame('ABC123', $dps->obterTexto('serv.cServ.cIntContrib'));
        $this->assertTrue($dps->tem('serv.cServ'));
        $this->assertFalse($dps->semCampo('serv.cServ.cIntContrib')->tem('serv.cServ.cIntContrib'));
        $this->assertStringContainsString('<cIntContrib>ABC123</cIntContrib>', $this->xml($dps));
    }

    public function test_campo_desconhecido_sugere_parecidos(): void
    {
        try {
            Dps::nova()->campo('serv.cServ.cTribNacc', '010401');
            $this->fail('Deveria falhar');
        } catch (CampoDesconhecido $e) {
            $this->assertStringContainsString('serv.cServ.cTribNac', $e->getMessage());
        }
    }

    public function test_grupo_nao_e_campo(): void
    {
        $this->expectException(ErroDeValidacao::class);
        $this->expectExceptionMessage('grupo');
        Dps::nova()->campo('serv.cServ', 'x');
    }

    public function test_indices_de_grupos_repetidos_sao_aceitos(): void
    {
        $dps = DpsDeTeste::base()->campo('IBSCBS.imovel.gUnidImob[1].cCIB', 'X');

        $this->assertSame('X', $dps->obterTexto('IBSCBS.imovel.gUnidImob[1].cCIB'));
    }

    public function test_identificacao(): void
    {
        $dps = DpsDeTeste::base()->emitidaPor(TipoEmitente::Tomador)->competencia(new \DateTimeImmutable('2026-12-09'));

        $this->assertSame('2', $dps->obterTexto('tpEmit'));
        $this->assertStringContainsString('<dCompet>2026-12-09</dCompet>', $this->xml($dps->prestador(cnpj: DpsDeTeste::CNPJ_PRESTADOR, nome: 'X')));
    }

    public function test_prestador_regimes(): void
    {
        $this->assertSame('2', DpsDeTeste::base()->mei()->obterTexto('prest.regTrib.opSimpNac'));
        $this->assertSame('1', DpsDeTeste::base()->naoOptanteDoSimples()->obterTexto('prest.regTrib.opSimpNac'));

        $dps = DpsDeTeste::base()->simplesNacional(RegimeApuracaoSimplesNacional::IssqnForaDoSimples)->regimeEspecial(RegimeEspecial::SociedadeDeProfissionais);
        $this->assertSame('2', $dps->obterTexto('prest.regTrib.regApTribSN'));
        $this->assertSame('6', $dps->obterTexto('prest.regTrib.regEspTrib'));
        $this->assertStringContainsString('<regEspTrib>6</regEspTrib>', $this->xml($dps));
    }

    public function test_simples_nao_apaga_regime_especial_ja_informado(): void
    {
        $dps = Dps::nova()->regimeEspecial(RegimeEspecial::Estimativa)->mei();

        $this->assertSame('2', $dps->obterTexto('prest.regTrib.regEspTrib'));
    }

    public function test_contato_do_prestador(): void
    {
        $dps = DpsDeTeste::base()->contato('(11) 99999-0000', 'fiscal@exemplo.com.br');

        $this->assertSame('11999990000', $dps->obterTexto('prest.fone'));
        $this->assertStringContainsString('<email>fiscal@exemplo.com.br</email>', $this->xml($dps));
    }

    public function test_tomador_pessoa_fisica_com_endereco(): void
    {
        $dps = DpsDeTeste::base()->tomador(
            cpf: '529.982.247-25',
            nome: 'Maria da Silva',
            email: 'maria@exemplo.com',
            endereco: Endereco::nacional('Rua A', '10', 'Centro', '3550308', '01001-000', 'Ap 3'),
        );

        $this->assertSame('52998224725', $dps->obterTexto('toma.CPF'));
        $this->assertNull($dps->obterTexto('toma.CNPJ'));
        $this->assertSame('01001000', $dps->obterTexto('toma.end.endNac.CEP'));
        $this->assertStringContainsString('<endNac><cMun>3550308</cMun><CEP>01001000</CEP></endNac>', $this->xml($dps));
    }

    public function test_tomador_com_cnpj_alfanumerico(): void
    {
        $dps = DpsDeTeste::base()->tomador(cnpj: '12.ABC.345/01DE-35', nome: 'Alfa Ltda');

        $this->assertSame('12ABC34501DE35', $dps->obterTexto('toma.CNPJ'));
        $this->xml($dps);
    }

    public function test_tomador_no_exterior(): void
    {
        $dps = DpsDeTeste::base()
            ->tomadorNoExterior('Foreign Co', Endereco::exterior('Main St', '100', 'Downtown', 'US', '10001', 'New York', 'NY'), nif: 'ABC123456')
            ->issExportacao('US');

        $this->assertSame('ABC123456', $dps->obterTexto('toma.NIF'));
        $this->assertSame('US', $dps->obterTexto('toma.end.endExt.cPais'));
        $this->assertStringContainsString('<endExt><cPais>US</cPais>', $this->xml($dps->prestadoNoExterior('US')));
    }

    public function test_tomador_no_exterior_exige_nif_ou_motivo(): void
    {
        $this->expectException(ErroDeValidacao::class);
        DpsDeTeste::base()->tomadorNoExterior('X', Endereco::exterior('A', '1', 'B', 'US', '1', 'C', 'D'));
    }

    public function test_tomador_sem_nif_por_motivo(): void
    {
        $dps = DpsDeTeste::base()->tomadorNoExterior('Foreign Co', Endereco::exterior('Main St', '100', 'Downtown', 'US', '10001', 'NY', 'NY'), semNif: MotivoNaoNif::Dispensado);

        $this->assertSame('1', $dps->obterTexto('toma.cNaoNIF'));
        $this->xml($dps);
    }

    public function test_so_uma_identificacao_por_parte(): void
    {
        $this->expectException(ErroDeValidacao::class);
        Dps::nova()->tomador(cnpj: DpsDeTeste::CNPJ_TOMADOR, cpf: '52998224725');
    }

    public function test_sem_tomador(): void
    {
        $dps = DpsDeTeste::base()->semTomador();

        $this->assertFalse($dps->tem('toma'));
        $this->assertStringNotContainsString('<toma>', $this->xml($dps));
    }

    public function test_intermediario(): void
    {
        $dps = DpsDeTeste::base()->intermediario(cnpj: '11.222.333/0001-81', nome: 'Intermediária SA', inscricaoMunicipal: '12345');

        $this->assertSame('11222333000181', $dps->obterTexto('interm.CNPJ'));
        $this->assertStringContainsString('<interm><CNPJ>11222333000181</CNPJ><IM>12345</IM><xNome>Intermediária SA</xNome></interm>', $this->xml($dps));
    }

    public function test_destinatario_diferente_do_tomador(): void
    {
        $dps = DpsDeTeste::base()->destinatario('Filial do Cliente', cnpj: DpsDeTeste::CNPJ_TOMADOR);

        $this->assertSame('1', $dps->obterTexto('indDest'));
        $this->assertSame('Filial do Cliente', $dps->obterTexto('dest.xNome'));
        $this->assertStringContainsString('<indDest>1</indDest><dest>', $this->xml($dps));
        $this->assertFalse($dps->destinatarioIgualAoTomador()->tem('dest'));
    }

    public function test_servico_com_codigos_opcionais(): void
    {
        $dps = DpsDeTeste::base()->servico('01.04.01', 'Desenvolvimento de sistema', '001', '1.1506.21.00', 'INT1');

        $this->assertSame('010401', $dps->obterTexto('serv.cServ.cTribNac'));
        $this->assertSame('115062100', $dps->obterTexto('serv.cServ.cNBS'));
        $this->xml($dps);
    }

    public function test_local_da_prestacao_troca_municipio_por_pais(): void
    {
        $dps = DpsDeTeste::base()->prestadoNoExterior('pt');

        $this->assertNull($dps->obterTexto('serv.locPrest.cLocPrestacao'));
        $this->assertSame('PT', $dps->obterTexto('serv.locPrest.cPaisPrestacao'));
        $this->assertFalse($dps->prestadoEm('3550308')->tem('serv.locPrest.cPaisPrestacao'));
    }

    public function test_obra(): void
    {
        $dps = DpsDeTeste::base()->obra(codigoDaObra: 'OBRA-1', inscricaoImobiliaria: '123.456');

        $this->assertSame('OBRA-1', $dps->obterTexto('serv.obra.cObra'));
        $this->xml($dps);
        $this->xml(DpsDeTeste::base()->obra(cep: '01001-000', logradouro: 'Rua A', numero: '1', bairro: 'Centro'));
    }

    public function test_evento(): void
    {
        $dps = DpsDeTeste::base()->evento('Show', '2026-12-20', new \DateTimeImmutable('2026-12-21'), identificador: 'EVT-01');

        $this->assertSame('Show', $dps->obterTexto('serv.atvEvento.xNome'));
        $this->assertStringContainsString('<dtFim>2026-12-21</dtFim>', $this->xml($dps));
    }

    public function test_comercio_exterior(): void
    {
        $dps = DpsDeTeste::base()
            ->issExportacao('US')
            ->comercioExterior('1', '0', '220', '00', '00', '0', '0', valorDaFatura: '1000.00', numeroDaFatura: '123');

        $this->assertSame('1000.00', $dps->obterTexto('serv.comExt.vFatura'));
        $this->xml($dps);
    }

    public function test_informacoes_complementares(): void
    {
        $dps = DpsDeTeste::base()->informacoesComplementares('Ref. contrato 7', pedido: 'PED-9', itensDoPedido: ['1', '2']);

        $this->assertSame('2', $dps->obterTexto('serv.infoCompl.gItemPed.xItemPed[1]'));
        $this->assertStringContainsString('<gItemPed><xItemPed>1</xItemPed><xItemPed>2</xItemPed></gItemPed>', $this->xml($dps));
    }

    public function test_valores_descontos_e_ajuste_de_base(): void
    {
        $dps = DpsDeTeste::base()
            ->valor(Dinheiro::de('2000.5'))
            ->descontoIncondicionado('100')
            ->descontoCondicionado('50.00')
            ->ajusteDeBase(Aliquota::de('10'));

        $this->assertSame('2000.50', $dps->obterTexto('valores.vServPrest.vServ'));
        $this->assertSame('100.00', $dps->obterTexto('valores.vDescCondIncond.vDescIncond'));
        $this->assertSame('10.00', $dps->obterTexto('valores.vAjusteBC.pAjusteBCISSQN'));
        $this->xml($dps);

        $trocado = $dps->ajusteDeBase('300.00');
        $this->assertFalse($trocado->tem('valores.vAjusteBC.pAjusteBCISSQN'));
        $this->assertSame('300.00', $trocado->obterTexto('valores.vAjusteBC.vAjusteBCISSQN'));
        $this->xml($trocado);
    }

    public function test_valor_recebido(): void
    {
        $this->assertSame('900.00', DpsDeTeste::base()->valorRecebido('900')->obterTexto('valores.vServPrest.vReceb'));
    }

    public function test_issqn_tributavel_retido_e_aliquota(): void
    {
        $dps = DpsDeTeste::base()->naoOptanteDoSimples()->issRetido()->aliquota('2.5');

        $this->assertSame('1', $dps->obterTexto('valores.trib.tribMun.tribISSQN'));
        $this->assertSame('2', $dps->obterTexto('valores.trib.tribMun.tpRetISSQN'));
        $this->assertSame('2.50', $dps->obterTexto('valores.trib.tribMun.pAliq'));
        $this->xml($dps);
    }

    public function test_issqn_retido_antes_ou_depois_de_tributavel(): void
    {
        $antes = Dps::nova()->issRetido(TipoRetencaoIssqn::RetidoPeloIntermediario)->issTributavel();

        $this->assertSame('3', $antes->obterTexto('valores.trib.tribMun.tpRetISSQN'));
    }

    public function test_issqn_imune_exportacao_e_nao_incidente(): void
    {
        $imune = DpsDeTeste::base()->issImune(TipoImunidade::Templos);
        $this->assertSame('2', $imune->obterTexto('valores.trib.tribMun.tribISSQN'));
        $this->assertSame('2', $imune->obterTexto('valores.trib.tribMun.tpImunidade'));
        $this->xml($imune);

        $this->assertSame('3', DpsDeTeste::base()->issExportacao()->obterTexto('valores.trib.tribMun.tribISSQN'));
        $this->assertSame('4', DpsDeTeste::base()->issNaoIncidente()->obterTexto('valores.trib.tribMun.tribISSQN'));
        $this->xml(DpsDeTeste::base()->issNaoIncidente());
    }

    public function test_beneficio_municipal_por_valor_e_por_percentual(): void
    {
        $porValor = DpsDeTeste::base()->beneficioMunicipal('12345678901234', '100');
        $this->assertSame('100.00', $porValor->obterTexto('valores.trib.tribMun.BM.vRedBCBM'));
        $this->xml($porValor);

        $porPercentual = $porValor->beneficioMunicipal('12345678901234', Aliquota::de('5'));
        $this->assertFalse($porPercentual->tem('valores.trib.tribMun.BM.vRedBCBM'));
        $this->assertSame('5.00', $porPercentual->obterTexto('valores.trib.tribMun.BM.pRedBCBM'));
        $this->xml($porPercentual);
    }

    public function test_exigibilidade_suspensa(): void
    {
        $dps = DpsDeTeste::base()->exigibilidadeSuspensa(TipoExigibilidadeSuspensa::DecisaoJudicial, str_repeat('1', 30));

        $this->assertSame('1', $dps->obterTexto('valores.trib.tribMun.exigSusp.tpSusp'));
        $this->xml($dps);
    }

    public function test_pis_cofins_e_retencoes_federais(): void
    {
        $dps = DpsDeTeste::base()
            ->pisCofins('01', baseDeCalculo: '1500', aliquotaPis: '0.65', aliquotaCofins: '3', valorPis: '9.75', valorCofins: '45', retencao: TipoRetencaoPisCofins::PisCofinsCsllRetidos)
            ->retencoesFederais(irrf: '22.50', csll: '15', contribuicaoPrevidenciaria: '0');

        $this->assertSame('3', $dps->obterTexto('valores.trib.tribFed.piscofins.tpRetPisCofins'));
        $this->assertSame('15.00', $dps->obterTexto('valores.trib.tribFed.vRetCSLL'));
        $this->xml($dps);
    }

    public function test_total_de_tributos_em_cada_forma_substitui_a_anterior(): void
    {
        $valores = DpsDeTeste::base()->totalDeTributos('10', '20', '30');
        $this->assertFalse($valores->tem('valores.trib.totTrib.indTotTrib'));
        $this->assertSame('20.00', $valores->obterTexto('valores.trib.totTrib.vTotTrib.vTotTribEst'));
        $this->xml($valores);

        $percentuais = $valores->totalDeTributos(Aliquota::de('1'), Aliquota::de('2'), Aliquota::de('3'));
        $this->assertFalse($percentuais->tem('valores.trib.totTrib.vTotTrib'));
        $this->assertSame('3.00', $percentuais->obterTexto('valores.trib.totTrib.pTotTrib.pTotTribMun'));
        $this->xml($percentuais);

        $simples = $percentuais->totalDeTributosSimples('4.5');
        $this->assertFalse($simples->tem('valores.trib.totTrib.pTotTrib'));
        $this->assertSame('4.50', $simples->obterTexto('valores.trib.totTrib.pTotTribSN'));
        $this->xml($simples);

        $this->assertSame('0', $simples->semTotalDeTributos()->obterTexto('valores.trib.totTrib.indTotTrib'));
        $this->assertSame([], $simples->semTotalDeTributos()->problemas());
    }

    public function test_total_de_tributos_nao_mistura_valor_e_percentual(): void
    {
        $this->expectException(ErroDeValidacao::class);
        DpsDeTeste::base()->totalDeTributos(Aliquota::de('1'), Dinheiro::de('2'), Aliquota::de('3'));
    }

    public function test_ibs_cbs(): void
    {
        $dps = DpsDeTeste::base()->ibsCbs(fn(IbsCbs $g): IbsCbs => $g
            ->consumoPessoal()
            ->indicadorDeOperacao('100301')
            ->situacaoTributaria('000', '000001'));

        $this->assertSame('000', $dps->obterTexto('IBSCBS.valores.trib.CST'));
        $this->assertSame('1', $dps->obterTexto('IBSCBS.indFinal'));
        $this->assertStringContainsString('<IBSCBS><indFinal>1</indFinal><cIndOp>100301</cIndOp>', $this->xml($dps));
    }

    public function test_ibs_cbs_substitui_o_grupo_anterior(): void
    {
        $dps = DpsDeTeste::base()
            ->ibsCbs(fn(IbsCbs $g): IbsCbs => $g->consumoPessoal()->situacaoTributaria('000', '000001'))
            ->ibsCbs(fn(IbsCbs $g): IbsCbs => $g->situacaoTributaria('200', '200001'));

        $this->assertNull($dps->obterTexto('IBSCBS.indFinal'));
        $this->assertSame('200', $dps->obterTexto('IBSCBS.valores.trib.CST'));
    }

    public function test_ibs_cbs_locacao_de_imovel_e_demais_grupos(): void
    {
        $dps = DpsDeTeste::base()->ibsCbs(fn(IbsCbs $g): IbsCbs => $g
            ->imovel('3550308')
            ->locacao('50', '3000.00', '100', '50', '2026-12-05')
            ->unidadeImobiliaria(0, inscricaoImobiliaria: '9999', cib: 'ABC12345')
            ->bemMovel(0, '84713012', 'Notebook', 2)
            ->tributacaoRegular('000', '000001')
            ->diferimento('10', '20', '30')
            ->creditoPresumido('01')
            ->situacaoTributaria('000', '000001'));

        $this->assertSame('3000.00', $dps->obterTexto('IBSCBS.imovel.gLocacao.vTotOper'));
        $this->assertSame('ABC12345', $dps->obterTexto('IBSCBS.imovel.gUnidImob[0].cCIB'));
        $this->assertSame('2', $dps->obterTexto('IBSCBS.bensMoveis[0].qtdNCMBemMovel'));
        $this->xml($dps);
    }

    public function test_substituicao(): void
    {
        $chave = '3550308' . '2' . '2' . '11222333000181' . '0000000000123' . '2612' . '00900' . 'A1B2' . '7';
        $dps = DpsDeTeste::base()->substitui($chave, MotivoSubstituicao::Outros, 'Correção de valor');

        $this->assertSame($chave, $dps->obterTexto('subst.chSubstda'));
        $this->assertSame('99', $dps->obterTexto('subst.cMotivo'));
        $this->assertStringContainsString('<subst><chSubstda>' . $chave . '</chSubstda><cMotivo>99</cMotivo><xMotivo>Correção de valor</xMotivo></subst>', $this->xml($dps));
    }

    public function test_de_campos(): void
    {
        $dps = Dps::deCampos(['serie' => '1', 'serv.cServ.cTribNac' => '010401']);

        $this->assertSame(['serie' => '1', 'serv.cServ.cTribNac' => '010401'], $dps->campos());
    }
}
