<?php

declare(strict_types=1);

namespace Andmarruda\NfseNacional;

use Andmarruda\NfseNacional\Dominio\Enums\IndicadorDeConsumoPessoal;
use Andmarruda\NfseNacional\Dominio\Enums\TipoDeEnteGovernamental;
use Andmarruda\NfseNacional\Dominio\Enums\TipoDeOperacaoComEnteGovernamental;
use Andmarruda\NfseNacional\Dominio\Leiaute\ArvoreDeCampos;
use Andmarruda\NfseNacional\Dominio\Valores\ChaveAcesso;
use Andmarruda\NfseNacional\Dominio\Valores\Dinheiro;

/**
 * Construtor do grupo IBS/CBS (`IBSCBS`) da DPS, no leiaute 1.02 (forma canônica).
 *
 * Uso: `$dps->ibsCbs(fn (IbsCbs $g) => $g->situacaoTributaria('000', '000001'))`.
 * Cada método grava só os caminhos de `infDPS.IBSCBS.…`; o que não tem método sai por `campo()`.
 */
final readonly class IbsCbs
{
    private function __construct(private ArvoreDeCampos $arvore) {}

    public static function novo(): self
    {
        return new self(ArvoreDeCampos::vazia());
    }

    /**
     * @internal usado por {@see Dps::ibsCbs()}
     */
    public function arvore(): ArvoreDeCampos
    {
        return $this->arvore;
    }

    /** Qualquer campo do grupo, relativo a `IBSCBS` (ex.: `valores.trib.gIBSCBS.cCredPres`). */
    public function campo(string $caminho, string|int|\Stringable|\DateTimeInterface|\BackedEnum $valor): self
    {
        return new self($this->arvore->com($caminho, $valor instanceof \BackedEnum ? $valor->value : $valor));
    }

    /** `IBSCBS.indFinal`: operação de uso ou consumo pessoal (art. 57). */
    public function consumoPessoal(IndicadorDeConsumoPessoal $indicador = IndicadorDeConsumoPessoal::Sim): self
    {
        return $this->campo('indFinal', $indicador);
    }

    /** `IBSCBS.cIndOp`: código do indicador da operação (6 dígitos). */
    public function indicadorDeOperacao(string $codigo): self
    {
        return $this->campo('cIndOp', $codigo);
    }

    /** `IBSCBS.tpOper`. */
    public function tipoDeOperacao(TipoDeOperacaoComEnteGovernamental $tipo): self
    {
        return $this->campo('tpOper', $tipo);
    }

    /** `IBSCBS.tpEnteGov`. */
    public function enteGovernamental(TipoDeEnteGovernamental $tipo): self
    {
        return $this->campo('tpEnteGov', $tipo);
    }

    /**
     * `IBSCBS.gRefNFSe.refNFSe[n]`: chaves de NFS-e referenciadas (até 99).
     *
     * @param  list<ChaveAcesso|string>  $chaves
     */
    public function referenciaNfse(array $chaves): self
    {
        $novo = $this;
        foreach ($chaves as $indice => $chave) {
            $novo = $novo->campo("gRefNFSe.refNFSe[{$indice}]", (string) ChaveAcesso::de((string) $chave));
        }

        return $novo;
    }

    /** `IBSCBS.valores.trib.CST` e `cClassTrib`: situação e classificação tributária. */
    public function situacaoTributaria(string $cst, string $classificacao): self
    {
        return $this->campo('valores.trib.CST', $cst)->campo('valores.trib.cClassTrib', $classificacao);
    }

    /** `IBSCBS.valores.trib.gIBSCBS.cCredPres`. */
    public function creditoPresumido(string $codigo): self
    {
        return $this->campo('valores.trib.gIBSCBS.cCredPres', $codigo);
    }

    /** `IBSCBS.valores.trib.gIBSCBS.gTribRegular`: tributação regular. */
    public function tributacaoRegular(string $cst, string $classificacao): self
    {
        return $this->campo('valores.trib.gIBSCBS.gTribRegular.CSTReg', $cst)
            ->campo('valores.trib.gIBSCBS.gTribRegular.cClassTribReg', $classificacao);
    }

    /** `IBSCBS.valores.trib.gIBSCBS.gDif`: percentuais de diferimento (UF, município, CBS). */
    public function diferimento(string $uf, string $municipio, string $cbs): self
    {
        return $this->campo('valores.trib.gIBSCBS.gDif.pDifUF', $uf)
            ->campo('valores.trib.gIBSCBS.gDif.pDifMun', $municipio)
            ->campo('valores.trib.gIBSCBS.gDif.pDifCBS', $cbs);
    }

    /**
     * `IBSCBS.imovel.cMun`: município do imóvel.
     */
    public function imovel(string $municipio): self
    {
        return $this->campo('imovel.cMun', $municipio);
    }

    /**
     * `IBSCBS.imovel.gLocacao`: locação de imóvel.
     */
    public function locacao(string $percentualDeCopropriedade, Dinheiro|string $valorTotalDaOperacao, Dinheiro|string|null $descontoIncondicionado = null, Dinheiro|string|null $descontoCondicionado = null, ?string $vencimentoOriginal = null): self
    {
        $novo = $this->campo('imovel.gLocacao.pCopropriedade', $percentualDeCopropriedade)
            ->campo('imovel.gLocacao.vTotOper', (string) $valorTotalDaOperacao);

        if ($descontoIncondicionado !== null) {
            $novo = $novo->campo('imovel.gLocacao.vDescIncondTot', (string) $descontoIncondicionado);
        }
        if ($descontoCondicionado !== null) {
            $novo = $novo->campo('imovel.gLocacao.vDescCondTot', (string) $descontoCondicionado);
        }

        return $vencimentoOriginal === null ? $novo : $novo->campo('imovel.gLocacao.dVencOrig', $vencimentoOriginal);
    }

    /**
     * `IBSCBS.imovel.gUnidImob[n]`: uma unidade imobiliária (até 99). Informe o CIB ou o endereço.
     */
    public function unidadeImobiliaria(int $indice, ?string $inscricaoImobiliaria = null, ?string $cib = null, ?string $cep = null, ?string $logradouro = null, ?string $numero = null, ?string $bairro = null, ?string $complemento = null): self
    {
        $base = "imovel.gUnidImob[{$indice}]";
        $campos = [
            $base . '.inscImobFisc' => $inscricaoImobiliaria,
            $base . '.cCIB' => $cib,
            $base . '.end.CEP' => $cep,
            $base . '.end.xLgr' => $logradouro,
            $base . '.end.nro' => $numero,
            $base . '.end.xCpl' => $complemento,
            $base . '.end.xBairro' => $bairro,
        ];

        $novo = $this;
        foreach ($campos as $caminho => $valor) {
            if ($valor !== null) {
                $novo = $novo->campo($caminho, $valor);
            }
        }

        return $novo;
    }

    /**
     * `IBSCBS.bensMoveis[n]`: bens móveis por NCM (até 1000).
     */
    public function bemMovel(int $indice, string $ncm, string $descricao, int $quantidade): self
    {
        return $this->campo("bensMoveis[{$indice}].cNCMBemMovel", $ncm)
            ->campo("bensMoveis[{$indice}].xNCMBemMovel", $descricao)
            ->campo("bensMoveis[{$indice}].qtdNCMBemMovel", $quantidade);
    }
}
