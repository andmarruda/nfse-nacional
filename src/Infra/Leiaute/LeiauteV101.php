<?php

declare(strict_types=1);

namespace Andmarruda\NfseNacional\Infra\Leiaute;

use Andmarruda\NfseNacional\Dominio\Leiaute\ReposicionarIbsCbsDaDps;

/**
 * Leiaute 1.01 (NT 004, fevereiro/2026). A forma canônica da árvore é a do 1.02 (ADR-0003); aqui
 * ficam só os ajustes 1.02 → 1.01 que a NT 009 declara como reposicionamento.
 *
 * Continuam sem equivalente no 1.01, e por isso falham com `CampoNaoSuportadoNoLeiaute` em vez de
 * serem convertidos por palpite: `vAjusteBC` (fusão de `vDedRed` e `gReeRepRes`, NT 009 item 2.3),
 * `imovel` reestruturado (item 2.6), `bensMoveis`, `condominios`, os campos novos de `comExt` e
 * `atvEvento`, e na NFS-e `emitRepres`, `verCalcIBSCBS` e os `vCalcAjusteBC*`.
 */
final class LeiauteV101 extends LeiauteGuiadoPorMetadados
{
    public static function padrao(): self
    {
        return self::doPacote('1.01');
    }

    /** Ex.: `1.01-prodrest-20261124`, os pacotes intermediários da produção restrita. */
    public static function doPacote(string $pacote): self
    {
        return new self(
            CarregadorDeMetadados::carregar($pacote),
            CarregadorDeMetadados::pastaDosXsd($pacote),
            [new ReposicionarIbsCbsDaDps('infDPS'), new ReposicionarIbsCbsDaDps('infNFSe.DPS.infDPS')],
        );
    }
}
