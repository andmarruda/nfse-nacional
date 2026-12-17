<?php

declare(strict_types=1);

namespace Andmarruda\NfseNacional\Dominio\Enums;

/**
 * Quem pode chamar a operação. Operações de município exigem e-CNPJ do município (módulo M9).
 */
enum Papel: string
{
    case Contribuinte = 'contribuinte';
    case Municipio = 'municipio';
}
