<?php

declare(strict_types=1);

namespace Andmarruda\NfseNacional\Infra\Leiaute;

use Andmarruda\NfseNacional\Dominio\Contratos\Leiaute;
use Andmarruda\NfseNacional\Dominio\Enums\FormacaoDaChave;
use Andmarruda\NfseNacional\Dominio\Erros\CampoNaoSuportadoNoLeiaute;
use Andmarruda\NfseNacional\Dominio\Erros\ErroDeConfiguracao;
use Andmarruda\NfseNacional\Dominio\Erros\ErroDeValidacao;
use Andmarruda\NfseNacional\Dominio\Erros\RespostaInesperada;
use Andmarruda\NfseNacional\Dominio\Leiaute\Ajuste;
use Andmarruda\NfseNacional\Dominio\Leiaute\ArvoreDeCampos;
use Andmarruda\NfseNacional\Dominio\Leiaute\MetadadosDoLeiaute;
use Andmarruda\NfseNacional\Dominio\Valores\ChaveAcesso;
use Andmarruda\NfseNacional\Dominio\Valores\ChaveDecomposta;
use Andmarruda\NfseNacional\Infra\Xml\LeitorXml;
use Andmarruda\NfseNacional\Nfse;
use DateTimeInterface;
use DOMDocument;
use DOMElement;
use Stringable;

/**
 * Serializa e lê usando os metadados gerados do XSD (SPEC-04, ADR-0003).
 *
 * Cada versão estende esta classe e declara só o que mudou de forma, em `ajustes()`.
 * O XML sai sem prefixo de namespace (A-15), sem declaração e sem assinatura.
 */
class LeiauteGuiadoPorMetadados implements Leiaute
{
    private const NS_ASSINATURA = 'http://www.w3.org/2000/09/xmldsig#';

    /** @var array<string, array<string, array{tipo: string, max: int|null}>> */
    private array $filhosPermitidos = [];

    /**
     * @param  list<Ajuste>  $ajustes  da forma canônica para este leiaute
     */
    public function __construct(
        private readonly MetadadosDoLeiaute $metadados,
        private readonly string $pastaDosXsd,
        private readonly array $ajustes = [],
        private readonly LeitorXml $leitor = new LeitorXml(),
    ) {}

    public function versao(): string
    {
        return $this->metadados->versao();
    }

    public function pacoteXsd(): string
    {
        return $this->metadados->pacote();
    }

    public function metadados(): MetadadosDoLeiaute
    {
        return $this->metadados;
    }

    public function arquivoXsd(string $raiz): string
    {
        $this->metadados->tipoDaRaiz($raiz);
        $candidatos = glob($this->pastaDosXsd . '/' . $raiz . '_v*.xsd') ?: [];

        if (count($candidatos) !== 1) {
            throw new ErroDeConfiguracao("Não achei o XSD da raiz {$raiz} em {$this->pastaDosXsd} (esperava {$raiz}_vX.Y.xsd).");
        }

        return $candidatos[0];
    }

    public function serializar(string $raiz, ArvoreDeCampos $arvore): string
    {
        $tipo = $this->metadados->tipoDaRaiz($raiz);

        foreach ($this->ajustes as $ajuste) {
            $arvore = $ajuste->aplicar($arvore);
        }

        $documento = new DOMDocument('1.0', 'UTF-8');
        $elemento = $documento->createElementNS($this->metadados->namespace(), $raiz);
        $documento->appendChild($elemento);

        $usados = [];
        $this->emitirConteudo($documento, $elemento, $tipo, '', $arvore, $usados);

        $sobras = array_values(array_diff($arvore->caminhos(), $usados));
        if ($sobras !== []) {
            $lista = implode(', ', array_slice($sobras, 0, 5)) . (count($sobras) > 5 ? ' …' : '');

            throw new CampoNaoSuportadoNoLeiaute("Campo(s) sem lugar no leiaute {$this->versao()}: {$lista}. Repetições exigem índice (grupo[0]) e o caminho deve existir neste leiaute.");
        }

        $xml = $documento->saveXML($elemento);

        return $xml === false ? throw new ErroDeValidacao('Não foi possível serializar o XML.') : $xml;
    }

    public function ler(string $xml): ArvoreDeCampos
    {
        $documento = $this->leitor->carregar($xml);
        $elemento = $documento->documentElement;
        if (! $elemento instanceof DOMElement) {
            throw new RespostaInesperada('XML sem elemento raiz.');
        }

        $raiz = (string) $elemento->localName;
        if ($elemento->namespaceURI !== $this->metadados->namespace() || ! isset($this->metadados->raizes()[$raiz])) {
            throw new RespostaInesperada("O XML não é um documento do leiaute {$this->versao()} (raiz {{$elemento->namespaceURI}}{$raiz}).");
        }

        $valores = [];
        $this->lerElemento($elemento, $this->metadados->tipoDaRaiz($raiz), '', $valores);
        $arvore = ArvoreDeCampos::de($valores);

        foreach (array_reverse($this->ajustes) as $ajuste) {
            $arvore = $ajuste->reverter($arvore);
        }

        return $arvore;
    }

    public function formacaoDaChave(): FormacaoDaChave
    {
        return $this->versao() === '1.02' ? FormacaoDaChave::V102 : FormacaoDaChave::V101;
    }

    public function lerChave(ChaveAcesso|string $chave): ChaveDecomposta
    {
        $chave = $chave instanceof ChaveAcesso ? $chave : ChaveAcesso::de($chave);

        return $chave->decompor($this->formacaoDaChave());
    }

    public function lerNfse(string $xml, array $alertas = []): Nfse
    {
        return Nfse::daArvore($xml, $this->ler($xml), $this->versao(), $alertas);
    }

    /**
     * @param  list<string>  $usados  caminhos consumidos (por referência)
     */
    private function emitirConteudo(DOMDocument $documento, DOMElement $elemento, string $tipo, string $prefixo, ArvoreDeCampos $arvore, array &$usados): void
    {
        $dados = $this->metadados->complexo($tipo);

        foreach ($dados['atributos'] as $atributo) {
            $caminho = $this->juntar($prefixo, '@' . $atributo['nome']);
            if ($arvore->obter($caminho) !== null) {
                $elemento->setAttribute($atributo['nome'], $this->formatar($arvore->obter($caminho), $atributo['tipo'], $caminho));
                $usados[] = $caminho;
            }
        }

        $this->emitirItens($documento, $elemento, $dados['elementos'], $prefixo, $arvore, $usados, $tipo);
    }

    /**
     * @param  list<array<string, mixed>>  $itens
     * @param  list<string>  $usados
     */
    private function emitirItens(DOMDocument $documento, DOMElement $pai, array $itens, string $prefixo, ArvoreDeCampos $arvore, array &$usados, string $tipoPai): void
    {
        foreach ($itens as $item) {
            if (isset($item['sequencia'])) {
                $grupo = $this->grupo($item['sequencia'], 'sequencia', $tipoPai);
                $this->emitirItens($documento, $pai, $grupo['itens'], $prefixo, $arvore, $usados, $tipoPai);

                continue;
            }

            if (isset($item['escolha'])) {
                $grupo = $this->grupo($item['escolha'], 'opcoes', $tipoPai);
                $this->emitirEscolha($documento, $pai, $grupo['itens'], $prefixo, $arvore, $usados, $tipoPai);

                continue;
            }

            $this->emitirElemento($documento, $pai, $item, $prefixo, $arvore, $usados);
        }
    }

    /**
     * @param  list<array<string, mixed>>  $opcoes
     * @param  list<string>  $usados
     */
    private function emitirEscolha(DOMDocument $documento, DOMElement $pai, array $opcoes, string $prefixo, ArvoreDeCampos $arvore, array &$usados, string $tipoPai): void
    {
        $preenchidas = [];
        foreach ($opcoes as $indice => $opcao) {
            if ($this->opcaoTemValor($opcao, $prefixo, $arvore)) {
                $preenchidas[] = $indice;
            }
        }

        if (count($preenchidas) > 1) {
            $nomes = array_map(fn(int $i): string => $this->nomeDaOpcao($opcoes[$i]), $preenchidas);

            throw new ErroDeValidacao('Só um destes campos pode ser informado em ' . ($prefixo === '' ? 'raiz' : $prefixo) . ': ' . implode(', ', $nomes) . '.');
        }

        if ($preenchidas !== []) {
            $this->emitirItens($documento, $pai, [$opcoes[$preenchidas[0]]], $prefixo, $arvore, $usados, $tipoPai);
        }
    }

    /**
     * @param  array<string, mixed>  $opcao
     */
    private function opcaoTemValor(array $opcao, string $prefixo, ArvoreDeCampos $arvore): bool
    {
        if (isset($opcao['sequencia'])) {
            foreach ($this->grupo($opcao['sequencia'], 'sequencia', '')['itens'] as $filho) {
                if ($this->opcaoTemValor($filho, $prefixo, $arvore)) {
                    return true;
                }
            }

            return false;
        }

        if (isset($opcao['escolha'])) {
            foreach ($this->grupo($opcao['escolha'], 'opcoes', '')['itens'] as $filho) {
                if ($this->opcaoTemValor($filho, $prefixo, $arvore)) {
                    return true;
                }
            }

            return false;
        }

        $nome = $this->textoDe($opcao, 'nome');

        return $this->caminhosDoElemento($opcao, $prefixo, $arvore) !== [] && $nome !== '';
    }

    /**
     * @param  array<string, mixed>  $opcao
     */
    private function nomeDaOpcao(array $opcao): string
    {
        if (isset($opcao['sequencia']) && is_array($opcao['sequencia']) && isset($opcao['sequencia']['itens']) && is_array($opcao['sequencia']['itens'])) {
            $nomes = [];
            foreach ($opcao['sequencia']['itens'] as $filho) {
                if (is_array($filho) && isset($filho['nome']) && is_string($filho['nome'])) {
                    $nomes[] = $filho['nome'];
                }
            }

            return '(' . implode(' + ', $nomes) . ')';
        }

        return $this->textoDe($opcao, 'nome');
    }

    /**
     * Caminhos de cada ocorrência do elemento presentes na árvore (um só se max = 1).
     *
     * @param  array<string, mixed>  $item
     * @return list<string>
     */
    private function caminhosDoElemento(array $item, string $prefixo, ArvoreDeCampos $arvore): array
    {
        $nome = $this->textoDe($item, 'nome');
        if ($nome === '' || isset($item['ref'])) {
            return [];
        }

        $base = $this->juntar($prefixo, $nome);
        $max = $item['max'] ?? 1;

        if ($max === 1) {
            return $arvore->tem($base) ? [$base] : [];
        }

        return array_map(static fn(int $i): string => $base . '[' . $i . ']', $arvore->indices($base));
    }

    /**
     * @param  array<string, mixed>  $item
     * @param  list<string>  $usados
     */
    private function emitirElemento(DOMDocument $documento, DOMElement $pai, array $item, string $prefixo, ArvoreDeCampos $arvore, array &$usados): void
    {
        if (isset($item['ref'])) {
            return; // <Signature> entra na assinatura, nunca na serialização.
        }

        $nome = $this->textoDe($item, 'nome');
        $tipo = $this->textoDe($item, 'tipo');
        $caminhos = $this->caminhosDoElemento($item, $prefixo, $arvore);
        $max = $item['max'] ?? 1;

        if (is_int($max) && $max > 1 && count($caminhos) > $max) {
            throw new ErroDeValidacao("O campo {$this->juntar($prefixo, $nome)} aceita no máximo {$max} ocorrências.");
        }

        foreach ($caminhos as $caminho) {
            $filho = $documento->createElementNS($this->metadados->namespace(), $nome);

            if ($this->metadados->ehComplexo($tipo)) {
                $this->emitirConteudo($documento, $filho, $tipo, $caminho, $arvore, $usados);
            } else {
                $valor = $arvore->obter($caminho);
                if ($valor === null) {
                    // Há valores abaixo de um campo que é folha neste leiaute.
                    throw new CampoNaoSuportadoNoLeiaute("O campo {$caminho} é um valor simples neste leiaute, mas a árvore tem campos abaixo dele.");
                }
                $filho->appendChild($documento->createTextNode($this->formatar($valor, $tipo, $caminho)));
                $usados[] = $caminho;
            }

            $pai->appendChild($filho);
        }
    }

    /**
     * @return array{itens: list<array<string, mixed>>}
     */
    private function grupo(mixed $grupo, string $chaveDosItens, string $tipoPai): array
    {
        if (! is_array($grupo)) {
            throw new ErroDeConfiguracao("Metadados malformados em {$tipoPai}.");
        }

        $max = $grupo['max'] ?? 1;
        $min = $grupo['min'] ?? 1;
        if ($max !== 1 || ($chaveDosItens === 'sequencia' && $min !== 1)) {
            throw new ErroDeConfiguracao("Grupo com ocorrência diferente de 1 em {$tipoPai} ainda não é suportado pelo leiaute guiado por metadados.");
        }

        $itens = $grupo['itens'] ?? $grupo['opcoes'] ?? [];

        /** @var list<array<string, mixed>> $lista */
        $lista = is_array($itens) ? array_values(array_filter($itens, is_array(...))) : [];

        return ['itens' => $lista];
    }

    private function formatar(string|int|Stringable|DateTimeInterface|null $valor, string $tipo, string $caminho): string
    {
        if ($valor instanceof DateTimeInterface) {
            return $this->formatarData($valor, $tipo, $caminho);
        }

        if ($valor instanceof Stringable || is_string($valor) || is_int($valor)) {
            return (string) $valor;
        }

        throw new ErroDeValidacao("Valor ausente em {$caminho}.");
    }

    private function formatarData(DateTimeInterface $data, string $tipo, string $caminho): string
    {
        $simples = $this->metadados->simples($tipo);
        $padroes = $simples['padroes'] ?? [];

        foreach (['Y-m-d\TH:i:sP', 'Y-m-d'] as $formato) {
            $texto = $data->format($formato);
            foreach ($padroes as $padrao) {
                if (preg_match('/^(?:' . str_replace('/', '\/', $padrao) . ')$/', $texto) === 1) {
                    return $texto;
                }
            }
        }

        throw new ErroDeValidacao("O campo {$caminho} ({$tipo}) não aceita uma data neste formato.");
    }

    /**
     * @param  array<string, string|int|Stringable|DateTimeInterface>  $valores
     */
    private function lerElemento(DOMElement $elemento, string $tipo, string $prefixo, array &$valores): void
    {
        $dados = $this->metadados->complexo($tipo);
        $atributos = array_column($dados['atributos'], 'nome');

        foreach ($elemento->attributes ?? [] as $atributo) {
            if ($atributo->namespaceURI === 'http://www.w3.org/2000/xmlns/') {
                continue;
            }
            if (! in_array($atributo->name, $atributos, true)) {
                throw new RespostaInesperada("Atributo '{$atributo->name}' não existe em {$this->descrever($prefixo, $elemento)} no leiaute {$this->versao()}.");
            }
            $valores[$this->juntar($prefixo, '@' . $atributo->name)] = $atributo->value;
        }

        $permitidos = $this->filhosDoTipo($tipo);
        $contagem = [];

        foreach ($elemento->childNodes as $no) {
            if (! $no instanceof DOMElement) {
                continue;
            }

            if ($no->namespaceURI === self::NS_ASSINATURA && $no->localName === 'Signature') {
                continue;
            }

            $nome = (string) $no->localName;
            $regra = $permitidos[$nome] ?? null;
            if ($regra === null || $no->namespaceURI !== $this->metadados->namespace()) {
                throw new RespostaInesperada("Elemento '{$nome}' inesperado em {$this->descrever($prefixo, $elemento)} no leiaute {$this->versao()}.");
            }

            $caminho = $this->juntar($prefixo, $nome);
            if ($regra['max'] !== 1) {
                $contagem[$nome] = ($contagem[$nome] ?? -1) + 1;
                $caminho .= '[' . $contagem[$nome] . ']';
            }

            if ($this->metadados->ehComplexo($regra['tipo'])) {
                $this->lerElemento($no, $regra['tipo'], $caminho, $valores);
            } else {
                $valores[$caminho] = $no->textContent;
            }
        }
    }

    private function descrever(string $prefixo, DOMElement $elemento): string
    {
        return $prefixo === '' ? (string) $elemento->localName : $prefixo;
    }

    /**
     * @return array<string, array{tipo: string, max: int|null}>
     */
    private function filhosDoTipo(string $tipo): array
    {
        if (isset($this->filhosPermitidos[$tipo])) {
            return $this->filhosPermitidos[$tipo];
        }

        $mapa = [];
        $this->coletarFilhos($this->metadados->complexo($tipo)['elementos'], $mapa);

        return $this->filhosPermitidos[$tipo] = $mapa;
    }

    /**
     * @param  list<array<string, mixed>>  $itens
     * @param  array<string, array{tipo: string, max: int|null}>  $mapa
     */
    private function coletarFilhos(array $itens, array &$mapa): void
    {
        foreach ($itens as $item) {
            if (isset($item['sequencia'])) {
                $this->coletarFilhos($this->grupo($item['sequencia'], 'sequencia', '')['itens'], $mapa);
            } elseif (isset($item['escolha'])) {
                $this->coletarFilhos($this->grupo($item['escolha'], 'opcoes', '')['itens'], $mapa);
            } elseif (isset($item['nome']) && is_string($item['nome']) && ! isset($item['ref'])) {
                $max = $item['max'] ?? 1;
                $mapa[$item['nome']] = ['tipo' => $this->textoDe($item, 'tipo'), 'max' => is_int($max) ? $max : null];
            }
        }
    }

    /**
     * @param  array<string, mixed>  $item
     */
    private function textoDe(array $item, string $chave): string
    {
        $valor = $item[$chave] ?? '';

        return is_string($valor) ? $valor : '';
    }

    private function juntar(string $prefixo, string $segmento): string
    {
        return $prefixo === '' ? $segmento : $prefixo . '.' . $segmento;
    }
}
