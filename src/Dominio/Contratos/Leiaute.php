<?php

declare(strict_types=1);

namespace Andmarruda\NfseNacional\Dominio\Contratos;

use Andmarruda\NfseNacional\Dominio\Leiaute\ArvoreDeCampos;
use Andmarruda\NfseNacional\Dominio\Leiaute\MetadadosDoLeiaute;

/**
 * Um leiaute da NFS-e Nacional. A árvore do domínio é independente de versão; cada leiaute a
 * posiciona usando metadados do XSD mais uma lista curta de ajustes (ADR-0003).
 *
 * Os métodos de Dps, Nfse e Evento entram nas tarefas T-023 e T-025, quando esses tipos existirem.
 */
interface Leiaute
{
    /** "1.01", "1.02". */
    public function versao(): string;

    /** Pasta em `resources/xsd`. */
    public function pacoteXsd(): string;

    public function metadados(): MetadadosDoLeiaute;

    /** Caminho do XSD cuja raiz é `$raiz` (`DPS`, `NFSe`, `evento`, `pedRegEvento`). */
    public function arquivoXsd(string $raiz): string;

    /** Árvore canônica → XML sem declaração e sem assinatura. */
    public function serializar(string $raiz, ArvoreDeCampos $arvore): string;

    /** XML → árvore canônica. A raiz é detectada pelo documento. */
    public function ler(string $xml): ArvoreDeCampos;
}
