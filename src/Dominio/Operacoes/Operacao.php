<?php

declare(strict_types=1);

namespace Andmarruda\NfseNacional\Dominio\Operacoes;

use Andmarruda\NfseNacional\Dominio\Enums\MetodoHttp;
use Andmarruda\NfseNacional\Dominio\Enums\Papel;
use Andmarruda\NfseNacional\Dominio\Enums\Sistema;
use Andmarruda\NfseNacional\Dominio\Enums\SituacaoDaOperacao;

/**
 * Lista fechada de todas as operações das APIs (inventário R-01 a R-54, SPEC-02).
 * O path é relativo à base do sistema e igual ao do Swagger, com a caixa original.
 */
enum Operacao: string
{
    // Sefin Nacional (contribuinte)
    case SefinEmitir = 'sefin.emitir';
    case SefinConsultarNfse = 'sefin.consultar_nfse';
    case SefinConsultarDps = 'sefin.consultar_dps';
    case SefinVerificarDps = 'sefin.verificar_dps';
    case SefinRegistrarEvento = 'sefin.registrar_evento';
    case SefinConsultarEvento = 'sefin.consultar_evento';
    case SefinListarEventos = 'sefin.listar_eventos';
    case SefinListarEventosDoTipo = 'sefin.listar_eventos_do_tipo';
    case SefinEmitirPorDecisaoJudicial = 'sefin.emitir_por_decisao_judicial';

    // ADN Contribuintes
    case AdnDistribuirDfe = 'adn_contribuintes.distribuir_dfe';
    case AdnConsultarEventosDaNfse = 'adn_contribuintes.consultar_eventos_da_nfse';

    // ADN Parâmetros Municipais
    case ParametrosConvenio = 'adn_parametrizacao.convenio';
    case ParametrosAliquota = 'adn_parametrizacao.aliquota';
    case ParametrosHistoricoDeAliquotas = 'adn_parametrizacao.historico_de_aliquotas';
    case ParametrosRegimesEspeciais = 'adn_parametrizacao.regimes_especiais';
    case ParametrosRetencoes = 'adn_parametrizacao.retencoes';
    case ParametrosBeneficio = 'adn_parametrizacao.beneficio';
    case ParametrosManterBeneficio = 'adn_parametrizacao.manter_beneficio';
    case ParametrosManterRegimesEspeciais = 'adn_parametrizacao.manter_regimes_especiais';
    case ParametrosManterRetencoes = 'adn_parametrizacao.manter_retencoes';

    // DANFSe no ADN (suspensa pela NT 008 v1.02)
    case AdnBaixarDanfse = 'adn_danfse.baixar';

    // Município: ADN Recepção, ADN Municípios e CNC
    case AdnReceberLote = 'adn_recepcao.receber_lote';
    case AdnMunicipiosDistribuirDfe = 'adn_municipios.distribuir_dfe';
    case AdnMunicipiosConsultarEventosDaNfse = 'adn_municipios.consultar_eventos_da_nfse';
    case CncReceber = 'cnc_recepcao.receber';
    case CncMunicipioConsultarCadastros = 'cnc_municipio.consultar_cadastros';
    case CncMunicipioConsultarCadastro = 'cnc_municipio.consultar_cadastro';
    case CncMunicipioConsultarMunicipio = 'cnc_municipio.consultar_municipio';
    case CncConsultarCadastro = 'cnc_consulta.consultar_cadastro';

    public function sistema(): Sistema
    {
        return $this->dados()[0];
    }

    public function metodo(): MetodoHttp
    {
        return $this->dados()[1];
    }

    /** Path relativo à base do sistema, com `{parametros}`. */
    public function path(): string
    {
        return $this->dados()[2];
    }

    /** Identificador do inventário (`docs/pesquisa/inventario-api.md`), quando houver. */
    public function recurso(): ?string
    {
        return $this->dados()[3];
    }

    public function papel(): Papel
    {
        return $this->dados()[4];
    }

    public function situacao(): SituacaoDaOperacao
    {
        return $this->dados()[5];
    }

    /** Repetição automática só para operações que não alteram estado (SPEC-12). */
    public function seguroRepetir(): bool
    {
        return $this->metodo()->seguroRepetir();
    }

    /**
     * @return list<string> nomes dos parâmetros de path, na ordem em que aparecem
     */
    public function parametrosDoPath(): array
    {
        preg_match_all('/\{([^}]+)\}/', $this->path(), $m);

        return $m[1];
    }

    /**
     * @return array{Sistema, MetodoHttp, string, ?string, Papel, SituacaoDaOperacao}
     */
    private function dados(): array
    {
        $c = Papel::Contribuinte;
        $m = Papel::Municipio;
        $ativa = SituacaoDaOperacao::Ativa;
        $planejada = SituacaoDaOperacao::Planejada;
        $inexistente = SituacaoDaOperacao::DocumentadaInexistente;

        return match ($this) {
            self::SefinEmitir => [Sistema::Sefin, MetodoHttp::Post, '/nfse', 'R-01', $c, $ativa],
            self::SefinConsultarNfse => [Sistema::Sefin, MetodoHttp::Get, '/nfse/{chaveAcesso}', 'R-02', $c, $ativa],
            self::SefinConsultarDps => [Sistema::Sefin, MetodoHttp::Get, '/dps/{id}', 'R-03', $c, $ativa],
            self::SefinVerificarDps => [Sistema::Sefin, MetodoHttp::Head, '/dps/{id}', 'R-04', $c, $ativa],
            self::SefinRegistrarEvento => [Sistema::Sefin, MetodoHttp::Post, '/nfse/{chaveAcesso}/eventos', 'R-05', $c, $ativa],
            self::SefinConsultarEvento => [Sistema::Sefin, MetodoHttp::Get, '/nfse/{chaveAcesso}/eventos/{tipoEvento}/{numSeqEvento}', 'R-06', $c, $ativa],
            self::SefinListarEventos => [Sistema::Sefin, MetodoHttp::Get, '/nfse/{chaveAcesso}/eventos', 'R-07', $c, $inexistente],
            self::SefinListarEventosDoTipo => [Sistema::Sefin, MetodoHttp::Get, '/nfse/{chaveAcesso}/eventos/{tipoEvento}', 'R-08', $c, $inexistente],
            self::SefinEmitirPorDecisaoJudicial => [Sistema::Sefin, MetodoHttp::Post, '/decisao-judicial/nfse', 'R-09', $c, $ativa],

            self::AdnDistribuirDfe => [Sistema::AdnContribuintes, MetodoHttp::Get, '/DFe/{NSU}', 'R-20', $c, $ativa],
            self::AdnConsultarEventosDaNfse => [Sistema::AdnContribuintes, MetodoHttp::Get, '/NFSe/{ChaveAcesso}/Eventos', 'R-21', $c, $ativa],

            self::ParametrosConvenio => [Sistema::AdnParametrizacao, MetodoHttp::Get, '/{codigoMunicipio}/convenio', 'R-30', $c, $ativa],
            self::ParametrosAliquota => [Sistema::AdnParametrizacao, MetodoHttp::Get, '/{codigoMunicipio}/{codigoServico}/{competencia}/aliquota', 'R-31', $c, $ativa],
            self::ParametrosHistoricoDeAliquotas => [Sistema::AdnParametrizacao, MetodoHttp::Get, '/{codigoMunicipio}/{codigoServico}/historicoaliquotas', 'R-32', $c, $ativa],
            self::ParametrosRegimesEspeciais => [Sistema::AdnParametrizacao, MetodoHttp::Get, '/{codigoMunicipio}/{codigoServico}/{competencia}/regimes_especiais', 'R-33', $c, $ativa],
            self::ParametrosRetencoes => [Sistema::AdnParametrizacao, MetodoHttp::Get, '/{codigoMunicipio}/{competencia}/retencoes', 'R-34', $c, $ativa],
            self::ParametrosBeneficio => [Sistema::AdnParametrizacao, MetodoHttp::Get, '/{codigoMunicipio}/{numeroBeneficio}/{competencia}/beneficio', 'R-35', $c, $ativa],
            self::ParametrosManterBeneficio => [Sistema::AdnParametrizacao, MetodoHttp::Post, '/{codigoMunicipio}/beneficiomunicipal/{idManut}', 'R-36', $m, $planejada],
            self::ParametrosManterRegimesEspeciais => [Sistema::AdnParametrizacao, MetodoHttp::Post, '/{codigoMunicipio}/regimes_especiais/{idManut}', 'R-37', $m, $planejada],
            self::ParametrosManterRetencoes => [Sistema::AdnParametrizacao, MetodoHttp::Post, '/{codigoMunicipio}/retencoes/{idManut}', 'R-38', $m, $planejada],

            self::AdnBaixarDanfse => [Sistema::AdnDanfse, MetodoHttp::Get, '/{chaveAcesso}', 'R-40', $c, SituacaoDaOperacao::Suspensa],

            self::AdnReceberLote => [Sistema::AdnRecepcao, MetodoHttp::Post, '/DFe', 'R-50', $m, $planejada],
            self::AdnMunicipiosDistribuirDfe => [Sistema::AdnMunicipios, MetodoHttp::Get, '/DFe/{NSU}', 'R-51', $m, $planejada],
            self::AdnMunicipiosConsultarEventosDaNfse => [Sistema::AdnMunicipios, MetodoHttp::Get, '/NFSe/{ChaveAcesso}/Eventos', null, $m, $planejada],
            self::CncReceber => [Sistema::CncRecepcao, MetodoHttp::Post, '/CNC', 'R-53', $m, $planejada],
            self::CncMunicipioConsultarCadastros => [Sistema::CncMunicipio, MetodoHttp::Get, '/cad/NSU', 'R-54', $m, $planejada],
            self::CncMunicipioConsultarCadastro => [Sistema::CncMunicipio, MetodoHttp::Get, '/cad/{inscricaoFederal}/{NSUMovimento}', 'R-54', $m, $planejada],
            self::CncMunicipioConsultarMunicipio => [Sistema::CncMunicipio, MetodoHttp::Get, '/mun/{codMunicipio}/{NSUMunicipio}', 'R-54', $m, $planejada],
            self::CncConsultarCadastro => [Sistema::CncConsulta, MetodoHttp::Get, '/cad', 'R-54', $m, $planejada],
        };
    }
}
