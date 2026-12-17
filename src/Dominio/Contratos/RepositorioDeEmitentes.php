<?php

declare(strict_types=1);

namespace Andmarruda\NfseNacional\Dominio\Contratos;

use Andmarruda\NfseNacional\Dominio\Emitentes\Emitente;

/**
 * De onde vêm os emitentes e seus certificados (ADR-0008). O driver `config` é o padrão;
 * o usuário pode trocar por Eloquent ou por classe própria.
 */
interface RepositorioDeEmitentes
{
    /**
     * @throws \Andmarruda\NfseNacional\Dominio\Erros\ErroDeConfiguracao se não existir
     */
    public function obter(string $nome): Emitente;

    /** O emitente usado quando nenhum é indicado. */
    public function padrao(): Emitente;

    /**
     * @return list<string> nomes dos emitentes conhecidos
     */
    public function nomes(): array;
}
