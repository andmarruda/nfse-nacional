<?php

declare(strict_types=1);

namespace Andmarruda\NfseNacional\Dominio\Enums;

enum MetodoHttp: string
{
    case Get = 'GET';
    case Head = 'HEAD';
    case Post = 'POST';

    /** GET e HEAD não alteram estado: repetir é inofensivo. */
    public function seguroRepetir(): bool
    {
        return $this !== self::Post;
    }
}
