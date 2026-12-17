<?php

declare(strict_types=1);

namespace Andmarruda\NfseNacional\Dominio\Erros;

/**
 * 401/403: o certificado não tem permissão sobre o recurso.
 */
class AcessoNegado extends NfseException {}
