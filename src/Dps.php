<?php

declare(strict_types=1);

namespace Andmarruda\NfseNacional;

use Andmarruda\NfseNacional\Dominio\Enums\Ambiente;
use Andmarruda\NfseNacional\Dominio\Enums\MotivoEmissaoPorTerceiro;
use Andmarruda\NfseNacional\Dominio\Enums\MotivoNaoNif;
use Andmarruda\NfseNacional\Dominio\Enums\MotivoSubstituicao;
use Andmarruda\NfseNacional\Dominio\Enums\RegimeApuracaoSimplesNacional;
use Andmarruda\NfseNacional\Dominio\Enums\RegimeEspecial;
use Andmarruda\NfseNacional\Dominio\Enums\TipoEmitente;
use Andmarruda\NfseNacional\Dominio\Enums\TipoExigibilidadeSuspensa;
use Andmarruda\NfseNacional\Dominio\Enums\TipoImunidade;
use Andmarruda\NfseNacional\Dominio\Enums\TipoRetencaoIssqn;
use Andmarruda\NfseNacional\Dominio\Enums\TipoRetencaoPisCofins;
use Andmarruda\NfseNacional\Dominio\Enums\TributacaoIssqn;
use Andmarruda\NfseNacional\Dominio\Erros\ErroDeValidacao;
use Andmarruda\NfseNacional\Dominio\Leiaute\ArvoreDeCampos;
use Andmarruda\NfseNacional\Dominio\Leiaute\CatalogoDeCaminhos;
use Andmarruda\NfseNacional\Dominio\Leiaute\ValidacaoLocalDaDps;
use Andmarruda\NfseNacional\Dominio\Valores\Aliquota;
use Andmarruda\NfseNacional\Dominio\Valores\ChaveAcesso;
use Andmarruda\NfseNacional\Dominio\Valores\CodigoMunicipio;
use Andmarruda\NfseNacional\Dominio\Valores\Dinheiro;
use Andmarruda\NfseNacional\Dominio\Valores\Endereco;
use Andmarruda\NfseNacional\Dominio\Valores\IdDps;
use Andmarruda\NfseNacional\Infra\Leiaute\CatalogoPadrao;
use BackedEnum;
use Closure;
use DateTimeInterface;
use Stringable;

/**
 * Declaração de Prestação de Serviço: uma árvore imutável de valores por caminho, na forma
 * canônica do leiaute 1.02 (SPEC-05). Os caminhos são relativos a `infDPS`.
 *
 * Cada método fluente devolve uma nova instância e só chama {@see self::campo()}; o PHPDoc diz
 * o caminho que preenche. Qualquer campo do leiaute sem método próprio entra por `campo()`,
 * o que garante cobertura de 100% dos campos.
 */
final readonly class Dps
{
    private function __construct(
        private ArvoreDeCampos $arvore,
        private CatalogoDeCaminhos $catalogo,
    ) {}

    public static function nova(?CatalogoDeCaminhos $catalogo = null): self
    {
        return new self(ArvoreDeCampos::vazia(), $catalogo ?? CatalogoPadrao::dps());
    }

    /**
     * @param  array<string, string|int|Stringable|DateTimeInterface>  $campos  caminho => valor
     */
    public static function deCampos(array $campos, ?CatalogoDeCaminhos $catalogo = null): self
    {
        $dps = self::nova($catalogo);
        foreach ($campos as $caminho => $valor) {
            $dps = $dps->campo((string) $caminho, $valor);
        }

        return $dps;
    }

    /**
     * Grava um campo. `$caminho` é relativo a `infDPS` (`serv.cServ.cTribNac`; grupos repetidos
     * com índice: `IBSCBS.imovel.gUnidImob[0].cCIB`; atributos com `@`: `@Id`).
     *
     * @throws \Andmarruda\NfseNacional\Dominio\Erros\CampoDesconhecido se o campo não existe em nenhum leiaute conhecido
     */
    public function campo(string $caminho, string|int|Stringable|DateTimeInterface|BackedEnum $valor): self
    {
        $this->catalogo->exigirFolha($caminho);

        return new self(
            $this->arvore->com($caminho, $valor instanceof BackedEnum ? (string) $valor->value : $valor),
            $this->catalogo,
        );
    }

    /** Remove um campo ou grupo inteiro (com tudo que está abaixo dele). */
    public function semCampo(string $caminho): self
    {
        return new self($this->arvore->sem($caminho), $this->catalogo);
    }

    public function obter(string $caminho): string|int|Stringable|DateTimeInterface|null
    {
        return $this->arvore->obter($caminho);
    }

    public function obterTexto(string $caminho): ?string
    {
        return $this->arvore->obterTexto($caminho);
    }

    public function tem(string $caminho): bool
    {
        return $this->arvore->tem($caminho) || ! $this->arvore->dentroDe($caminho)->estaVazia();
    }

    /**
     * @return array<string, string|int|Stringable|DateTimeInterface>
     */
    public function campos(): array
    {
        return $this->arvore->todos();
    }

    public function arvore(): ArvoreDeCampos
    {
        return $this->arvore;
    }

    /**
     * A árvore pronta para o leiaute: tudo sob `infDPS` e o atributo `versao` da raiz.
     */
    public function paraArvore(string $versaoDoLeiaute): ArvoreDeCampos
    {
        return $this->arvore->comPrefixo('infDPS')->com('@versao', $versaoDoLeiaute);
    }

    /**
     * Validação local mínima (SPEC-05); o XSD é conferido na serialização.
     *
     * @throws ErroDeValidacao
     */
    public function validarLocalmente(): void
    {
        ValidacaoLocalDaDps::exigirValida($this->arvore);
    }

    /**
     * @return list<string>
     */
    public function problemas(): array
    {
        return ValidacaoLocalDaDps::problemas($this->arvore);
    }

    // ---------------------------------------------------------------- identificação

    /** `infDPS.@Id`: calculado no caso de uso de emissão. */
    public function id(IdDps $id): self
    {
        return $this->campo('@Id', $id->valor());
    }

    /** `tpAmb`: ambiente do contexto (A-13). Normalmente preenchido pela emissão. */
    public function ambiente(Ambiente $ambiente): self
    {
        return $this->campo('tpAmb', $ambiente->tpAmb());
    }

    /** `verAplic`: versão do aplicativo emissor. */
    public function versaoDoAplicativo(string $versao): self
    {
        return $this->campo('verAplic', $versao);
    }

    /** `serie`: 1 a 5 dígitos. */
    public function serie(string|int $serie): self
    {
        return $this->campo('serie', (string) $serie);
    }

    /** `nDPS`: número da DPS, sem zeros à esquerda. */
    public function numero(string|int $numero): self
    {
        return $this->campo('nDPS', (string) $numero);
    }

    /** `dCompet`: data de competência (AAAA-MM-DD ou data). */
    public function competencia(string|DateTimeInterface $data): self
    {
        return $this->campo('dCompet', $data);
    }

    /** `dhEmi`: data e hora de emissão, com fuso. */
    public function emitidaEm(string|DateTimeInterface $dataHora): self
    {
        return $this->campo('dhEmi', $dataHora);
    }

    /** `tpEmit`: quem emite a DPS. */
    public function emitidaPor(TipoEmitente $emitente): self
    {
        return $this->campo('tpEmit', $emitente);
    }

    /** `cMotivoEmisTI`: motivo de emissão por tomador ou intermediário. */
    public function motivoDaEmissaoPorTerceiro(MotivoEmissaoPorTerceiro $motivo): self
    {
        return $this->campo('cMotivoEmisTI', $motivo);
    }

    /** `finNFSe`: finalidade da emissão (0 = NFS-e regular, o único valor do XSD). */
    public function finalidade(string $codigo = '0'): self
    {
        return $this->campo('finNFSe', $codigo);
    }

    /** `cLocEmi`: município emissor. */
    public function localDeEmissao(string|int|CodigoMunicipio $municipio): self
    {
        return $this->campo('cLocEmi', self::municipio($municipio));
    }

    // ---------------------------------------------------------------- prestador

    /**
     * `prest.CNPJ|CPF|NIF|cNaoNIF`, `prest.CAEPF`, `prest.IM`, `prest.xNome`, `prest.email`, `prest.fone`, `prest.end.*`.
     * Quando o prestador emite (tpEmit = 1), nome, endereço e NIF não são informados (A-14).
     */
    public function prestador(
        ?string $cnpj = null,
        ?string $cpf = null,
        ?string $nif = null,
        ?MotivoNaoNif $semNif = null,
        ?string $caepf = null,
        ?string $inscricaoMunicipal = null,
        ?string $nome = null,
        ?Endereco $endereco = null,
        ?string $fone = null,
        ?string $email = null,
    ): self {
        return $this->parte('prest', $cnpj, $cpf, $nif, $semNif, $caepf, $inscricaoMunicipal, $nome, $endereco, $fone, $email);
    }

    /**
     * `prest.regTrib.opSimpNac` = 3 (ME/EPP) e, se informado, `regApTribSN`.
     * Grava `regEspTrib` = 0 (nenhum) se ainda não houver, porque o XSD o exige.
     */
    public function simplesNacional(?RegimeApuracaoSimplesNacional $regimeDeApuracao = null): self
    {
        $dps = $this->campo('prest.regTrib.opSimpNac', '3')->regimeEspecialPadrao();

        return $regimeDeApuracao === null ? $dps : $dps->campo('prest.regTrib.regApTribSN', $regimeDeApuracao);
    }

    /** `prest.regTrib.opSimpNac` = 2 (MEI). */
    public function mei(): self
    {
        return $this->campo('prest.regTrib.opSimpNac', '2')->regimeEspecialPadrao();
    }

    /** `prest.regTrib.opSimpNac` = 1 (não optante). */
    public function naoOptanteDoSimples(): self
    {
        return $this->campo('prest.regTrib.opSimpNac', '1')->regimeEspecialPadrao();
    }

    /** `prest.regTrib.regEspTrib`. */
    public function regimeEspecial(RegimeEspecial $regime): self
    {
        return $this->campo('prest.regTrib.regEspTrib', $regime);
    }

    /** `prest.fone` e `prest.email`. */
    public function contato(?string $fone = null, ?string $email = null): self
    {
        $dps = $this;
        if ($fone !== null) {
            $dps = $dps->campo('prest.fone', self::soDigitos($fone));
        }

        return $email === null ? $dps : $dps->campo('prest.email', $email);
    }

    // ---------------------------------------------------------------- tomador, intermediário, destinatário

    /**
     * `toma.CNPJ|CPF|NIF|cNaoNIF`, `toma.CAEPF`, `toma.IM`, `toma.xNome`, `toma.email`, `toma.fone`, `toma.end.*`.
     */
    public function tomador(
        ?string $cnpj = null,
        ?string $cpf = null,
        ?string $nif = null,
        ?MotivoNaoNif $semNif = null,
        ?string $nome = null,
        ?string $email = null,
        ?string $fone = null,
        ?Endereco $endereco = null,
        ?string $inscricaoMunicipal = null,
        ?string $caepf = null,
    ): self {
        return $this->parte('toma', $cnpj, $cpf, $nif, $semNif, $caepf, $inscricaoMunicipal, $nome, $endereco, $fone, $email);
    }

    /**
     * Tomador domiciliado no exterior: `toma.NIF` (ou `cNaoNIF`), `toma.xNome` e `toma.end.endExt.*`.
     */
    public function tomadorNoExterior(string $nome, Endereco $endereco, ?string $nif = null, ?MotivoNaoNif $semNif = null, ?string $email = null): self
    {
        if (($nif === null) === ($semNif === null)) {
            throw new ErroDeValidacao('Tomador no exterior: informe o NIF ou o motivo de não informá-lo (um dos dois).');
        }

        return $this->tomador(nif: $nif, semNif: $semNif, nome: $nome, email: $email, endereco: $endereco);
    }

    /** Sem tomador identificado: remove o grupo `toma`. */
    public function semTomador(): self
    {
        return $this->semCampo('toma');
    }

    /**
     * `interm.CNPJ|CPF|NIF|cNaoNIF`, `interm.CAEPF`, `interm.IM`, `interm.xNome`, `interm.email`, `interm.fone`, `interm.end.*`.
     */
    public function intermediario(
        ?string $cnpj = null,
        ?string $cpf = null,
        ?string $nif = null,
        ?MotivoNaoNif $semNif = null,
        ?string $nome = null,
        ?string $email = null,
        ?string $fone = null,
        ?Endereco $endereco = null,
        ?string $inscricaoMunicipal = null,
        ?string $caepf = null,
    ): self {
        return $this->parte('interm', $cnpj, $cpf, $nif, $semNif, $caepf, $inscricaoMunicipal, $nome, $endereco, $fone, $email);
    }

    /** `indDest` = 0: o destinatário é o próprio tomador. Remove `dest`. */
    public function destinatarioIgualAoTomador(): self
    {
        return $this->semCampo('dest')->campo('indDest', '0');
    }

    /**
     * `indDest` = 1 e `dest.CNPJ|CPF|NIF|cNaoNIF`, `dest.xNome`, `dest.email`, `dest.fone`, `dest.end.*`.
     */
    public function destinatario(
        string $nome,
        ?string $cnpj = null,
        ?string $cpf = null,
        ?string $nif = null,
        ?MotivoNaoNif $semNif = null,
        ?string $email = null,
        ?string $fone = null,
        ?Endereco $endereco = null,
    ): self {
        return $this->semCampo('dest')->campo('indDest', '1')
            ->parte('dest', $cnpj, $cpf, $nif, $semNif, null, null, $nome, $endereco, $fone, $email);
    }

    // ---------------------------------------------------------------- serviço

    /**
     * `serv.cServ.cTribNac`, `xDescServ`, e opcionais `cTribMun`, `cNBS`, `cIntContrib`.
     */
    public function servico(string $codigoTributacaoNacional, string $descricao, ?string $codigoTributacaoMunicipal = null, ?string $nbs = null, ?string $codigoInterno = null): self
    {
        $dps = $this->campo('serv.cServ.cTribNac', self::soDigitos($codigoTributacaoNacional))->campo('serv.cServ.xDescServ', $descricao);

        if ($codigoTributacaoMunicipal !== null) {
            $dps = $dps->campo('serv.cServ.cTribMun', $codigoTributacaoMunicipal);
        }
        if ($nbs !== null) {
            $dps = $dps->campo('serv.cServ.cNBS', self::soDigitos($nbs));
        }

        return $codigoInterno === null ? $dps : $dps->campo('serv.cServ.cIntContrib', $codigoInterno);
    }

    /** `serv.locPrest.cLocPrestacao`: município da prestação. */
    public function prestadoEm(string|int|CodigoMunicipio $municipio): self
    {
        return $this->semCampo('serv.locPrest')->campo('serv.locPrest.cLocPrestacao', self::municipio($municipio));
    }

    /** `serv.locPrest.cPaisPrestacao`: país da prestação (ISO 2 letras). */
    public function prestadoNoExterior(string $pais): self
    {
        return $this->semCampo('serv.locPrest')->campo('serv.locPrest.cPaisPrestacao', strtoupper($pais));
    }

    /**
     * `serv.obra.*`: construção civil. Informe o código da obra, o CIB ou o endereço (CEP + logradouro…).
     */
    public function obra(?string $codigoDaObra = null, ?string $cib = null, ?string $inscricaoImobiliaria = null, ?string $cep = null, ?string $logradouro = null, ?string $numero = null, ?string $bairro = null, ?string $complemento = null): self
    {
        return $this->semCampo('serv.obra')->camposOpcionais([
            'serv.obra.inscImobFisc' => $inscricaoImobiliaria,
            'serv.obra.cObra' => $codigoDaObra,
            'serv.obra.cCIB' => $cib,
            'serv.obra.end.CEP' => $cep === null ? null : self::soDigitos($cep),
            'serv.obra.end.xLgr' => $logradouro,
            'serv.obra.end.nro' => $numero,
            'serv.obra.end.xCpl' => $complemento,
            'serv.obra.end.xBairro' => $bairro,
        ]);
    }

    /**
     * `serv.atvEvento.*`: atividade de evento. Informe o identificador ou o endereço.
     */
    public function evento(string $nome, string|DateTimeInterface $inicio, string|DateTimeInterface $fim, ?string $identificador = null, ?string $cep = null, ?string $logradouro = null, ?string $numero = null, ?string $bairro = null, ?string $complemento = null): self
    {
        return $this->semCampo('serv.atvEvento')->camposOpcionais([
            'serv.atvEvento.xNome' => $nome,
            'serv.atvEvento.dtIni' => $inicio,
            'serv.atvEvento.dtFim' => $fim,
            'serv.atvEvento.idAtvEvt' => $identificador,
            'serv.atvEvento.end.CEP' => $cep === null ? null : self::soDigitos($cep),
            'serv.atvEvento.end.xLgr' => $logradouro,
            'serv.atvEvento.end.nro' => $numero,
            'serv.atvEvento.end.xCpl' => $complemento,
            'serv.atvEvento.end.xBairro' => $bairro,
        ]);
    }

    /**
     * `serv.comExt.*`: comércio exterior de serviços. Os códigos são os do XSD (`TSModoPrestacao`,
     * `TSVincPrest`, `TSMecAFComExPrest`, `TSMecAFComExToma`, `TSMovTempBens`, `TSEnvMDIC`).
     */
    public function comercioExterior(
        string $modoDePrestacao,
        string $vinculo,
        string $moeda,
        string $mecanismoDeApoioDoPrestador,
        string $mecanismoDeApoioDoTomador,
        string $movimentacaoTemporariaDeBens,
        string $enviadoAoMdic,
        Dinheiro|string|null $valorDaFatura = null,
        ?string $numeroDaFatura = null,
        ?string $declaracaoDeImportacao = null,
        ?string $declaracaoDeExportacao = null,
        ?string $contratoDeCambio = null,
    ): self {
        return $this->semCampo('serv.comExt')->camposOpcionais([
            'serv.comExt.mdPrestacao' => $modoDePrestacao,
            'serv.comExt.vincPrest' => $vinculo,
            'serv.comExt.tpMoeda' => $moeda,
            'serv.comExt.nFatura' => $numeroDaFatura,
            'serv.comExt.vFatura' => $valorDaFatura === null ? null : (string) self::dinheiro($valorDaFatura),
            'serv.comExt.mecAFComexP' => $mecanismoDeApoioDoPrestador,
            'serv.comExt.mecAFComexT' => $mecanismoDeApoioDoTomador,
            'serv.comExt.movTempBens' => $movimentacaoTemporariaDeBens,
            'serv.comExt.nDUIMP' => $declaracaoDeImportacao,
            'serv.comExt.nDUE' => $declaracaoDeExportacao,
            'serv.comExt.mdic' => $enviadoAoMdic,
            'serv.comExt.nContCambio' => $contratoDeCambio,
        ]);
    }

    /**
     * `serv.infoCompl.*`: informações complementares.
     *
     * @param  list<string>  $itensDoPedido  `gItemPed.xItemPed[n]` (até 99)
     */
    public function informacoesComplementares(?string $texto = null, ?string $documentoTecnico = null, ?string $documentoReferenciado = null, ?string $pedido = null, array $itensDoPedido = []): self
    {
        $dps = $this->camposOpcionais([
            'serv.infoCompl.xInfComp' => $texto,
            'serv.infoCompl.idDocTec' => $documentoTecnico,
            'serv.infoCompl.docRef' => $documentoReferenciado,
            'serv.infoCompl.xPed' => $pedido,
        ]);

        foreach ($itensDoPedido as $indice => $item) {
            $dps = $dps->campo("serv.infoCompl.gItemPed.xItemPed[{$indice}]", $item);
        }

        return $dps;
    }

    // ---------------------------------------------------------------- valores

    /** `valores.vServPrest.vServ`: valor do serviço. */
    public function valor(Dinheiro|string $valor): self
    {
        return $this->campo('valores.vServPrest.vServ', (string) self::dinheiro($valor));
    }

    /** `valores.vServPrest.vReceb`: valor recebido pelo prestador (intermediação). */
    public function valorRecebido(Dinheiro|string $valor): self
    {
        return $this->campo('valores.vServPrest.vReceb', (string) self::dinheiro($valor));
    }

    /** `valores.vDescCondIncond.vDescIncond`. */
    public function descontoIncondicionado(Dinheiro|string $valor): self
    {
        return $this->campo('valores.vDescCondIncond.vDescIncond', (string) self::dinheiro($valor));
    }

    /** `valores.vDescCondIncond.vDescCond`. */
    public function descontoCondicionado(Dinheiro|string $valor): self
    {
        return $this->campo('valores.vDescCondIncond.vDescCond', (string) self::dinheiro($valor));
    }

    /**
     * `valores.vAjusteBC.pAjusteBCISSQN` (percentual) ou `vAjusteBCISSQN` (valor): só um dos dois.
     */
    public function ajusteDeBase(Aliquota|Dinheiro|string $ajuste): self
    {
        $dps = $this->semCampo('valores.vAjusteBC.pAjusteBCISSQN')->semCampo('valores.vAjusteBC.vAjusteBCISSQN');

        return $ajuste instanceof Aliquota
            ? $dps->campo('valores.vAjusteBC.pAjusteBCISSQN', $ajuste->formatar(2))
            : $dps->campo('valores.vAjusteBC.vAjusteBCISSQN', (string) self::dinheiro($ajuste));
    }

    // ---------------------------------------------------------------- ISSQN

    /**
     * `valores.trib.tribMun.tribISSQN` = 1 e, se ainda não houver, `tpRetISSQN` = 1 (não retido).
     */
    public function issTributavel(): self
    {
        return $this->tributacaoDoIssqn(TributacaoIssqn::Tributavel);
    }

    /** `tribISSQN` = 2 e `tpImunidade`. */
    public function issImune(TipoImunidade $tipo): self
    {
        return $this->tributacaoDoIssqn(TributacaoIssqn::Imunidade)->campo('valores.trib.tribMun.tpImunidade', $tipo);
    }

    /** `tribISSQN` = 3 (exportação de serviço) e, se informado, `cPaisResult`. */
    public function issExportacao(?string $paisDoResultado = null): self
    {
        $dps = $this->tributacaoDoIssqn(TributacaoIssqn::Exportacao);

        return $paisDoResultado === null ? $dps : $dps->campo('valores.trib.tribMun.cPaisResult', strtoupper($paisDoResultado));
    }

    /** `tribISSQN` = 4 (não incidência). */
    public function issNaoIncidente(): self
    {
        return $this->tributacaoDoIssqn(TributacaoIssqn::NaoIncidencia);
    }

    /** `valores.trib.tribMun.tpRetISSQN`: retenção do ISSQN. */
    public function issRetido(TipoRetencaoIssqn $por = TipoRetencaoIssqn::RetidoPeloTomador): self
    {
        return $this->campo('valores.trib.tribMun.tpRetISSQN', $por);
    }

    /** `valores.trib.tribMun.pAliq`: alíquota do ISSQN (até 9,99). */
    public function aliquota(Aliquota|string $aliquota): self
    {
        return $this->campo('valores.trib.tribMun.pAliq', self::formatarAliquota($aliquota));
    }

    /**
     * `valores.trib.tribMun.BM.*`: benefício municipal, com redução em valor ou em percentual.
     */
    public function beneficioMunicipal(string $numero, Dinheiro|Aliquota|string|null $reducao = null): self
    {
        $dps = $this->semCampo('valores.trib.tribMun.BM')->campo('valores.trib.tribMun.BM.nBM', $numero);

        return match (true) {
            $reducao === null => $dps,
            $reducao instanceof Aliquota => $dps->campo('valores.trib.tribMun.BM.pRedBCBM', $reducao->formatar(2)),
            default => $dps->campo('valores.trib.tribMun.BM.vRedBCBM', (string) self::dinheiro($reducao)),
        };
    }

    /** `valores.trib.tribMun.exigSusp.tpSusp` e `nProcesso` (30 dígitos). */
    public function exigibilidadeSuspensa(TipoExigibilidadeSuspensa $tipo, string $numeroDoProcesso): self
    {
        return $this->campo('valores.trib.tribMun.exigSusp.tpSusp', $tipo)->campo('valores.trib.tribMun.exigSusp.nProcesso', $numeroDoProcesso);
    }

    // ---------------------------------------------------------------- tributos federais

    /**
     * `valores.trib.tribFed.piscofins.*`: CST (`TSTipoCST`) e os demais campos, quando informados.
     */
    public function pisCofins(
        string $cst,
        Dinheiro|string|null $baseDeCalculo = null,
        Aliquota|string|null $aliquotaPis = null,
        Aliquota|string|null $aliquotaCofins = null,
        Dinheiro|string|null $valorPis = null,
        Dinheiro|string|null $valorCofins = null,
        ?TipoRetencaoPisCofins $retencao = null,
    ): self {
        return $this->semCampo('valores.trib.tribFed.piscofins')->camposOpcionais([
            'valores.trib.tribFed.piscofins.CST' => $cst,
            'valores.trib.tribFed.piscofins.vBCPisCofins' => $baseDeCalculo === null ? null : (string) self::dinheiro($baseDeCalculo),
            'valores.trib.tribFed.piscofins.pAliqPis' => $aliquotaPis === null ? null : self::formatarAliquota($aliquotaPis),
            'valores.trib.tribFed.piscofins.pAliqCofins' => $aliquotaCofins === null ? null : self::formatarAliquota($aliquotaCofins),
            'valores.trib.tribFed.piscofins.vPis' => $valorPis === null ? null : (string) self::dinheiro($valorPis),
            'valores.trib.tribFed.piscofins.vCofins' => $valorCofins === null ? null : (string) self::dinheiro($valorCofins),
            'valores.trib.tribFed.piscofins.tpRetPisCofins' => $retencao,
        ]);
    }

    /** `valores.trib.tribFed.vRetIRRF`, `vRetCSLL` e `vRetCP`. */
    public function retencoesFederais(Dinheiro|string|null $irrf = null, Dinheiro|string|null $csll = null, Dinheiro|string|null $contribuicaoPrevidenciaria = null): self
    {
        return $this->camposOpcionais([
            'valores.trib.tribFed.vRetIRRF' => $irrf === null ? null : (string) self::dinheiro($irrf),
            'valores.trib.tribFed.vRetCSLL' => $csll === null ? null : (string) self::dinheiro($csll),
            'valores.trib.tribFed.vRetCP' => $contribuicaoPrevidenciaria === null ? null : (string) self::dinheiro($contribuicaoPrevidenciaria),
        ]);
    }

    // ---------------------------------------------------------------- total de tributos

    /**
     * `valores.trib.totTrib.vTotTrib.*` (se receber {@see Dinheiro}) ou `pTotTrib.*` (se receber
     * {@see Aliquota}), nas três esferas. Substitui qualquer outra opção de total de tributos.
     */
    public function totalDeTributos(Dinheiro|Aliquota|string $federal, Dinheiro|Aliquota|string $estadual, Dinheiro|Aliquota|string $municipal): self
    {
        $dps = $this->semTotalDeTributosAnterior();

        if ($federal instanceof Aliquota || $estadual instanceof Aliquota || $municipal instanceof Aliquota) {
            return $dps->campo('valores.trib.totTrib.pTotTrib.pTotTribFed', self::percentual($federal))
                ->campo('valores.trib.totTrib.pTotTrib.pTotTribEst', self::percentual($estadual))
                ->campo('valores.trib.totTrib.pTotTrib.pTotTribMun', self::percentual($municipal));
        }

        return $dps->campo('valores.trib.totTrib.vTotTrib.vTotTribFed', (string) self::dinheiro($federal))
            ->campo('valores.trib.totTrib.vTotTrib.vTotTribEst', (string) self::dinheiro($estadual))
            ->campo('valores.trib.totTrib.vTotTrib.vTotTribMun', (string) self::dinheiro($municipal));
    }

    /** `valores.trib.totTrib.indTotTrib` = 0: não informa total de tributos. */
    public function semTotalDeTributos(): self
    {
        return $this->semTotalDeTributosAnterior()->campo('valores.trib.totTrib.indTotTrib', '0');
    }

    /** `valores.trib.totTrib.pTotTribSN`: percentual do Simples Nacional. */
    public function totalDeTributosSimples(Aliquota|string $percentual): self
    {
        return $this->semTotalDeTributosAnterior()->campo('valores.trib.totTrib.pTotTribSN', self::formatarAliquota($percentual));
    }

    // ---------------------------------------------------------------- IBS/CBS e substituição

    /**
     * `IBSCBS.*`: grupo do IBS/CBS, montado por um {@see IbsCbs}. Substitui o grupo anterior.
     *
     * @param  Closure(IbsCbs): IbsCbs  $monta
     */
    public function ibsCbs(Closure $monta): self
    {
        $dps = $this->semCampo('IBSCBS');
        foreach ($monta(IbsCbs::novo())->arvore()->todos() as $caminho => $valor) {
            $dps = $dps->campo('IBSCBS.' . $caminho, $valor);
        }

        return $dps;
    }

    /**
     * `subst.chSubstda`, `cMotivo` e, se informada, `xMotivo`: substituição de NFS-e.
     */
    public function substitui(ChaveAcesso|string $chave, MotivoSubstituicao $motivo, ?string $descricao = null): self
    {
        $dps = $this->campo('subst.chSubstda', (string) ChaveAcesso::de((string) $chave))->campo('subst.cMotivo', $motivo);

        return $descricao === null ? $dps : $dps->campo('subst.xMotivo', $descricao);
    }

    // ---------------------------------------------------------------- apoio

    private function regimeEspecialPadrao(): self
    {
        return $this->tem('prest.regTrib.regEspTrib') ? $this : $this->campo('prest.regTrib.regEspTrib', RegimeEspecial::Nenhum);
    }

    private function tributacaoDoIssqn(TributacaoIssqn $tributacao): self
    {
        $dps = $this->campo('valores.trib.tribMun.tribISSQN', $tributacao);

        return $dps->tem('valores.trib.tribMun.tpRetISSQN') ? $dps : $dps->campo('valores.trib.tribMun.tpRetISSQN', TipoRetencaoIssqn::NaoRetido);
    }

    private function semTotalDeTributosAnterior(): self
    {
        return $this->semCampo('valores.trib.totTrib');
    }

    /**
     * @param  array<string, string|int|Stringable|DateTimeInterface|BackedEnum|null>  $campos
     */
    private function camposOpcionais(array $campos): self
    {
        $dps = $this;
        foreach ($campos as $caminho => $valor) {
            if ($valor !== null) {
                $dps = $dps->campo($caminho, $valor);
            }
        }

        return $dps;
    }

    private function parte(string $grupo, ?string $cnpj, ?string $cpf, ?string $nif, ?MotivoNaoNif $semNif, ?string $caepf, ?string $inscricaoMunicipal, ?string $nome, ?Endereco $endereco, ?string $fone, ?string $email): self
    {
        $identificacao = array_filter([$cnpj, $cpf, $nif, $semNif], static fn(mixed $v): bool => $v !== null);
        if (count($identificacao) > 1) {
            throw new ErroDeValidacao("Em '{$grupo}' informe só um entre CNPJ, CPF, NIF e motivo de não informar o NIF.");
        }

        $dps = $this;
        if ($identificacao !== []) {
            // CNPJ, CPF, NIF e cNaoNIF são opções do mesmo `choice`: trocar a identificação não deixa a anterior.
            foreach (['CNPJ', 'CPF', 'NIF', 'cNaoNIF'] as $opcao) {
                $dps = $dps->semCampo($grupo . '.' . $opcao);
            }
        }

        $dps = $dps->camposOpcionais([
            $grupo . '.CNPJ' => $cnpj === null ? null : strtoupper((string) preg_replace('/[.\/\-\s]/', '', $cnpj)),
            $grupo . '.CPF' => $cpf === null ? null : self::soDigitos($cpf),
            $grupo . '.NIF' => $nif,
            $grupo . '.cNaoNIF' => $semNif,
            $grupo . '.CAEPF' => $caepf === null ? null : self::soDigitos($caepf),
            $grupo . '.IM' => $inscricaoMunicipal,
            $grupo . '.xNome' => $nome,
            $grupo . '.fone' => $fone === null ? null : self::soDigitos($fone),
            $grupo . '.email' => $email,
        ]);

        if ($endereco !== null) {
            $dps = $dps->semCampo($grupo . '.end');
            foreach ($endereco->campos($grupo) as $caminho => $valor) {
                $dps = $dps->campo($caminho, $valor);
            }
        }

        return $dps;
    }

    private static function municipio(string|int|CodigoMunicipio $municipio): string
    {
        return $municipio instanceof CodigoMunicipio ? $municipio->codigo() : CodigoMunicipio::de($municipio)->codigo();
    }

    private static function dinheiro(Dinheiro|string $valor): Dinheiro
    {
        return $valor instanceof Dinheiro ? $valor : Dinheiro::de($valor);
    }

    private static function formatarAliquota(Aliquota|string $valor): string
    {
        return ($valor instanceof Aliquota ? $valor : Aliquota::de($valor))->formatar(2);
    }

    private static function percentual(Dinheiro|Aliquota|string $valor): string
    {
        if ($valor instanceof Dinheiro) {
            throw new ErroDeValidacao('Total de tributos: não misture valores e percentuais.');
        }

        return self::formatarAliquota($valor);
    }

    private static function soDigitos(string $texto): string
    {
        return (string) preg_replace('/\D/', '', $texto);
    }
}
