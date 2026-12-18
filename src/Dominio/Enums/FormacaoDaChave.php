<?php

declare(strict_types=1);

namespace Andmarruda\NfseNacional\Dominio\Enums;

/**
 * As duas formações da chave de acesso da NFS-e. Têm 50 caracteres cada, então só o leiaute
 * da nota diz qual se aplica (inventário, seção 8).
 */
enum FormacaoDaChave: string
{
    /** cMun(7) ambGer(1) tipoInsc(1) inscrição(14) nNFSe(13) AAMM(4) código aleatório(9) DV(1). */
    case V101 = '1.01';

    /** cMun(7) ambGer(1) tipoInsc(1) inscrição(14) nNFSe(13) AAMM(4) série DPS(5) aleatório(4) DV(1). */
    case V102 = '1.02';
}
