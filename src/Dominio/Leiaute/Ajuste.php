<?php

declare(strict_types=1);

namespace Andmarruda\NfseNacional\Dominio\Leiaute;

/**
 * Diferença entre a forma canônica da árvore (leiaute mais novo) e a de um leiaute específico.
 * `aplicar` leva da canônica para o leiaute (ao serializar); `reverter` faz o caminho de volta (ao ler).
 */
interface Ajuste
{
    public function aplicar(ArvoreDeCampos $arvore): ArvoreDeCampos;

    public function reverter(ArvoreDeCampos $arvore): ArvoreDeCampos;
}
