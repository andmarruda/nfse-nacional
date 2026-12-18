<?php

declare(strict_types=1);

use Andmarruda\NfseNacional\Dominio\Enums\TipoDeEnteGovernamental;
use Andmarruda\NfseNacional\IbsCbs;
use Andmarruda\NfseNacional\Tests\Apoio\DpsDeTeste;

/** Com IBS/CBS completo. */
return DpsDeTeste::base()->naoOptanteDoSimples()->ibsCbs(fn(IbsCbs $g): IbsCbs => $g->consumoPessoal(\Andmarruda\NfseNacional\Dominio\Enums\IndicadorDeConsumoPessoal::Nao)->indicadorDeOperacao("100301")->enteGovernamental(TipoDeEnteGovernamental::Municipio)->tipoDeOperacao(\Andmarruda\NfseNacional\Dominio\Enums\TipoDeOperacaoComEnteGovernamental::FornecimentoEPagamentoConcomitantes)->situacaoTributaria("000", "000001")->creditoPresumido("01")->tributacaoRegular("000", "000001")->diferimento("10.00", "20.00", "30.00"));
