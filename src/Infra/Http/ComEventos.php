<?php

declare(strict_types=1);

namespace Andmarruda\NfseNacional\Infra\Http;

use Andmarruda\NfseNacional\Dominio\Certificado\Certificado;
use Andmarruda\NfseNacional\Dominio\Contratos\Despachante;
use Andmarruda\NfseNacional\Dominio\Contratos\Relogio;
use Andmarruda\NfseNacional\Dominio\Contratos\Transporte;
use Andmarruda\NfseNacional\Dominio\Erros\FalhaDeTransporte;
use Andmarruda\NfseNacional\Dominio\Erros\LimiteDeRequisicoes;
use Andmarruda\NfseNacional\Dominio\Transporte\Requisicao;
use Andmarruda\NfseNacional\Dominio\Transporte\RequisicaoEnviada;
use Andmarruda\NfseNacional\Dominio\Transporte\Resposta;
use Throwable;

/**
 * Emite `RequisicaoEnviada` a cada tentativa, com sucesso ou falha, e garante o Id de correlação.
 */
final class ComEventos implements Transporte
{
    public function __construct(
        private readonly Transporte $interno,
        private readonly Despachante $despachante,
        private readonly Relogio $relogio,
        private readonly bool $registrarCorpo = false,
    ) {}

    public function enviar(Requisicao $requisicao, Certificado $certificado): Resposta
    {
        if ($requisicao->correlacao === '') {
            $requisicao = $requisicao->comCorrelacao(bin2hex(random_bytes(8)));
        }

        $inicio = $this->relogio->agoraEmMs();

        try {
            $resposta = $this->interno->enviar($requisicao, $certificado);
        } catch (Throwable $erro) {
            $status = $erro instanceof FalhaDeTransporte ? $erro->status : ($erro instanceof LimiteDeRequisicoes ? 429 : null);
            $this->despachar($requisicao, $status, $inicio, $erro::class, null);

            throw $erro;
        }

        $this->despachar($requisicao, $resposta->status, $inicio, null, $resposta->corpo);

        return $resposta;
    }

    private function despachar(Requisicao $requisicao, ?int $status, int $inicio, ?string $erro, ?string $recebido): void
    {
        $this->despachante->despachar(new RequisicaoEnviada(
            metodo: $requisicao->metodo->value,
            url: $requisicao->url,
            status: $status,
            duracaoMs: max(0, $this->relogio->agoraEmMs() - $inicio),
            correlacao: $requisicao->correlacao,
            erro: $erro,
            corpoEnviado: $this->registrarCorpo ? $requisicao->corpo : null,
            corpoRecebido: $this->registrarCorpo ? $recebido : null,
        ));
    }
}
