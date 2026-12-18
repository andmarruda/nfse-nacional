<?php

declare(strict_types=1);

namespace Andmarruda\NfseNacional\Ferramentas;

use RuntimeException;
use SimpleXMLElement;
use ZipArchive;

/**
 * Leitor mínimo de .xlsx (só valores): suficiente para as planilhas oficiais dos anexos.
 * Só desenvolvimento; não entra no pacote. Fórmulas devolvem o valor em cache (ou vazio).
 */
final class LeitorDeXlsx
{
    /** @var list<string> */
    private array $textos = [];

    /** @var array<string, string> nome da aba → caminho dentro do zip */
    private array $abas = [];

    private ZipArchive $zip;

    public function __construct(string $arquivo)
    {
        $this->zip = new ZipArchive();
        if ($this->zip->open($arquivo) !== true) {
            throw new RuntimeException("Não consegui abrir {$arquivo} como xlsx.");
        }

        $this->carregarTextos();
        $this->carregarAbas();
    }

    /**
     * @return list<string>
     */
    public function nomesDasAbas(): array
    {
        return array_keys($this->abas);
    }

    /**
     * Linhas da aba; cada linha é uma lista indexada pela coluna (A = 0). Células vazias = null.
     *
     * @return list<list<string|null>>
     */
    public function linhas(string $aba): array
    {
        $caminho = $this->abas[$aba] ?? throw new RuntimeException("Aba inexistente: {$aba}.");
        $xml = $this->xml($caminho);

        $linhas = [];
        foreach ($xml->sheetData->row ?? [] as $linha) {
            $celulas = [];
            $maior = -1;
            foreach ($linha->c as $celula) {
                $coluna = $this->coluna((string) $celula['r']);
                $celulas[$coluna] = $this->valor($celula);
                $maior = max($maior, $coluna);
            }

            $completa = [];
            for ($i = 0; $i <= $maior; $i++) {
                $completa[] = $celulas[$i] ?? null;
            }
            $linhas[] = $completa;
        }

        return $linhas;
    }

    private function valor(SimpleXMLElement $celula): ?string
    {
        $tipo = (string) $celula['t'];

        if ($tipo === 'inlineStr') {
            return $this->texto($celula->is);
        }

        if (! isset($celula->v)) {
            return null;
        }

        $valor = (string) $celula->v;

        return match ($tipo) {
            's' => $this->textos[(int) $valor] ?? null,
            default => $valor === '' ? null : $valor,
        };
    }

    private function carregarTextos(): void
    {
        if ($this->zip->locateName('xl/sharedStrings.xml') === false) {
            return;
        }

        foreach ($this->xml('xl/sharedStrings.xml')->si as $si) {
            $this->textos[] = $this->texto($si);
        }
    }

    private function texto(SimpleXMLElement $no): string
    {
        if (isset($no->t)) {
            return (string) $no->t;
        }

        $texto = '';
        foreach ($no->r as $trecho) {
            $texto .= (string) $trecho->t;
        }

        return $texto;
    }

    private function carregarAbas(): void
    {
        $livro = $this->xml('xl/workbook.xml');
        $relacoes = [];
        foreach ($this->xml('xl/_rels/workbook.xml.rels')->Relationship as $relacao) {
            $relacoes[(string) $relacao['Id']] = (string) $relacao['Target'];
        }

        $livro->registerXPathNamespace('m', 'http://schemas.openxmlformats.org/spreadsheetml/2006/main');
        foreach ($livro->sheets->sheet ?? [] as $aba) {
            $id = (string) $aba->attributes('http://schemas.openxmlformats.org/officeDocument/2006/relationships')['id'];
            $alvo = $relacoes[$id] ?? throw new RuntimeException("Aba sem relação: {$id}.");
            $this->abas[(string) $aba['name']] = str_starts_with($alvo, '/') ? ltrim($alvo, '/') : 'xl/' . $alvo;
        }
    }

    private function coluna(string $referencia): int
    {
        preg_match('/^[A-Z]+/', $referencia, $m);
        $indice = 0;
        foreach (str_split($m[0] ?? 'A') as $letra) {
            $indice = $indice * 26 + (ord($letra) - 64);
        }

        return $indice - 1;
    }

    private function xml(string $caminho): SimpleXMLElement
    {
        $conteudo = $this->zip->getFromName($caminho);
        if ($conteudo === false) {
            throw new RuntimeException("Arquivo ausente no xlsx: {$caminho}.");
        }

        $xml = simplexml_load_string($conteudo);

        return $xml === false ? throw new RuntimeException("XML inválido em {$caminho}.") : $xml;
    }
}
