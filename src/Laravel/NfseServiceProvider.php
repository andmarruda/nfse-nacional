<?php

declare(strict_types=1);

namespace Andmarruda\NfseNacional\Laravel;

use Illuminate\Support\ServiceProvider;

/**
 * Ponto de entrada do pacote no Laravel (SPEC-11). Nesta tarefa (T-001) só existe o esqueleto;
 * config, bindings e facade chegam nas tarefas seguintes.
 */
final class NfseServiceProvider extends ServiceProvider
{
    public function register(): void {}

    public function boot(): void {}
}
