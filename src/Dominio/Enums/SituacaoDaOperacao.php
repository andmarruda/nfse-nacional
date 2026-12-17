<?php

declare(strict_types=1);

namespace Andmarruda\NfseNacional\Dominio\Enums;

enum SituacaoDaOperacao: string
{
    /** Existe no Swagger e o pacote a oferece. */
    case Ativa = 'ativa';

    /** Existe, mas o governo a suspendeu ou a move para outro sistema. */
    case Suspensa = 'suspensa';

    /** Existe no Swagger; o pacote a oferecerá em marco posterior. */
    case Planejada = 'planejada';

    /** Descrita no manual PDF e ausente do Swagger; depende de teste em produção restrita. */
    case DocumentadaInexistente = 'documentada_inexistente';
}
