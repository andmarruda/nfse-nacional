<?php

declare(strict_types=1);

namespace Andmarruda\NfseNacional\Infra\Leiaute;

use Andmarruda\NfseNacional\Dominio\Contratos\Leiaute;

/**
 * Leiautes que esta versão do pacote sabe serializar. Adicionar um leiaute novo = uma linha aqui
 * (mais pasta XSD, metadados gerados e a classe com seus ajustes).
 */
final class LeiautesInstalados
{
    /**
     * @return array<string, callable(): Leiaute>
     */
    public static function fabricas(): array
    {
        return [
            '1.01' => LeiauteV101::padrao(...),
            '1.02' => LeiauteV102::padrao(...),
        ];
    }
}
