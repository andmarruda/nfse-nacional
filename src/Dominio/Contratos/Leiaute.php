<?php

declare(strict_types=1);

namespace Andmarruda\NfseNacional\Dominio\Contratos;

use Andmarruda\NfseNacional\Dominio\Enums\FormacaoDaChave;
use Andmarruda\NfseNacional\Dominio\Leiaute\ArvoreDeCampos;
use Andmarruda\NfseNacional\Dominio\Leiaute\MetadadosDoLeiaute;
use Andmarruda\NfseNacional\Dominio\Valores\ChaveAcesso;
use Andmarruda\NfseNacional\Dominio\Valores\ChaveDecomposta;
use Andmarruda\NfseNacional\Nfse;

/**
 * Um leiaute da NFS-e Nacional. A árvore do domínio é independente de versão; cada leiaute a
 * posiciona usando metadados do XSD mais uma lista curta de ajustes (ADR-0003).
 *
 * Os métodos de Evento entram na tarefa T-050, quando esse tipo existir.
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

    /** Como a chave de acesso de 50 caracteres é formada neste leiaute (ela não diz de qual é). */
    public function formacaoDaChave(): FormacaoDaChave;

    /** Separa os campos da chave conforme a formação deste leiaute. */
    public function lerChave(ChaveAcesso|string $chave): ChaveDecomposta;

    /** Árvore canônica → XML sem declaração e sem assinatura. */
    public function serializar(string $raiz, ArvoreDeCampos $arvore): string;

    /** XML → árvore canônica. A raiz é detectada pelo documento. */
    public function ler(string $xml): ArvoreDeCampos;

    /**
     * NFS-e autorizada a partir do XML; `xml()` devolve o documento original.
     *
     * @param  list<string>  $alertas
     */
    public function lerNfse(string $xml, array $alertas = []): Nfse;
}
