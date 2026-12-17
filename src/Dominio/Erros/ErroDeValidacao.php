<?php

declare(strict_types=1);

namespace Andmarruda\NfseNacional\Dominio\Erros;

/**
 * Detectado localmente: nada foi enviado.
 */
class ErroDeValidacao extends NfseException implements NadaFoiEnviado {}
