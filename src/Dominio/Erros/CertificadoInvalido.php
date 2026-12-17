<?php

declare(strict_types=1);

namespace Andmarruda\NfseNacional\Dominio\Erros;

/**
 * Certificado expirado, senha errada, formato inválido ou sem uso de cliente.
 */
class CertificadoInvalido extends NfseException implements NadaFoiEnviado {}
