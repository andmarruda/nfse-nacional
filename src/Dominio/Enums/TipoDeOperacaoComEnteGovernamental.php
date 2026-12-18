<?php

declare(strict_types=1);

namespace Andmarruda\NfseNacional\Dominio\Enums;

/**
 * Tipo de operação com entes governamentais ou outros serviços sobre bens imóveis.
 *
 * XSD: `TSRTCTpOper` (campo `IBSCBS.tpOper`). O valor é o código oficial; o teste compara com as
 * enumerações dos metadados de todos os leiautes.
 */
enum TipoDeOperacaoComEnteGovernamental: string
{
    case FornecimentoComPagamentoPosterior = '1';
    case RecebimentoComFornecimentoRealizado = '2';
    case FornecimentoComPagamentoRealizado = '3';
    case RecebimentoComFornecimentoPosterior = '4';
    case FornecimentoEPagamentoConcomitantes = '5';

    public function descricao(): string
    {
        return match ($this) {
            self::FornecimentoComPagamentoPosterior => 'Fornecimento com pagamento posterior',
            self::RecebimentoComFornecimentoRealizado => 'Recebimento do pagamento com fornecimento já realizado',
            self::FornecimentoComPagamentoRealizado => 'Fornecimento com pagamento já realizado',
            self::RecebimentoComFornecimentoPosterior => 'Recebimento do pagamento com fornecimento posterior',
            self::FornecimentoEPagamentoConcomitantes => 'Fornecimento e recebimento do pagamento concomitantes',
        };
    }
}
