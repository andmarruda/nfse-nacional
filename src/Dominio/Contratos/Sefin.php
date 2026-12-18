<?php

declare(strict_types=1);

namespace Andmarruda\NfseNacional\Dominio\Contratos;

use Andmarruda\NfseNacional\Dominio\Sefin\RespostaDeEmissao;
use Andmarruda\NfseNacional\Dominio\Sefin\ResultadoConsultaDps;
use Andmarruda\NfseNacional\Dominio\Transporte\ContextoDeChamada;
use Andmarruda\NfseNacional\Dominio\Valores\ChaveAcesso;
use Andmarruda\NfseNacional\Dominio\Valores\IdDps;

/**
 * Sefin Nacional, operações do contribuinte (SPEC-06). Um método por operação; sem regra de negócio.
 *
 * @throws \Andmarruda\NfseNacional\Dominio\Erros\AcessoNegado 401/403
 * @throws \Andmarruda\NfseNacional\Dominio\Erros\LimiteDeRequisicoes 429
 * @throws \Andmarruda\NfseNacional\Dominio\Erros\FalhaDeTransporte rede, timeout, 5xx
 * @throws \Andmarruda\NfseNacional\Dominio\Erros\RespostaInesperada corpo fora do contrato
 */
interface Sefin
{
    /**
     * R-01. `$dpsAssinada` é o XML da DPS já assinado, sem compactar.
     *
     * @throws \Andmarruda\NfseNacional\Dominio\Erros\RejeicaoFiscal 400, com todos os apontamentos
     */
    public function emitir(ContextoDeChamada $contexto, string $dpsAssinada): RespostaDeEmissao;

    /**
     * R-02. Devolve o XML da NFS-e descompactado.
     *
     * @throws \Andmarruda\NfseNacional\Dominio\Erros\NaoEncontrado 404
     * @throws \Andmarruda\NfseNacional\Dominio\Erros\RequisicaoInvalida 400
     */
    public function consultarNfse(ContextoDeChamada $contexto, ChaveAcesso $chave): string;

    /**
     * R-03. 404 não é erro: `gerada = false`.
     *
     * @throws \Andmarruda\NfseNacional\Dominio\Erros\RequisicaoInvalida 400
     */
    public function consultarDps(ContextoDeChamada $contexto, IdDps $id): ResultadoConsultaDps;

    /**
     * R-04. `HEAD /dps/{id}`: 200 existe, 404 não existe.
     *
     * @throws \Andmarruda\NfseNacional\Dominio\Erros\RequisicaoInvalida 400
     */
    public function existeDps(ContextoDeChamada $contexto, IdDps $id): bool;

    /**
     * R-09. Só a chamada; o caso de uso é a T-080. `$nfseAssinada` é o XML da NFS-e inteira.
     *
     * @throws \Andmarruda\NfseNacional\Dominio\Erros\RejeicaoFiscal 400
     */
    public function emitirPorDecisaoJudicial(ContextoDeChamada $contexto, string $nfseAssinada): RespostaDeEmissao;
}
