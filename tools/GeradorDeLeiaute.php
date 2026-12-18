<?php

declare(strict_types=1);

namespace Andmarruda\NfseNacional\Ferramentas;

use DOMDocument;
use DOMElement;
use DOMNode;
use RuntimeException;

/**
 * Lê um pacote de XSD da NFS-e Nacional e gera os metadados do leiaute (SPEC-04, ADR-0003).
 *
 * Ferramenta de desenvolvimento: não entra no autoload de produção. É determinística (FF-06) e
 * **falha** diante de qualquer construção de XSD que não saiba tratar, em vez de ignorar.
 *
 * Suportado: include, import (só xmldsig), element (name/type/ref/minOccurs/maxOccurs, tipo anônimo),
 * complexType com sequence/choice aninhados e attribute, simpleType com restriction e as facetas
 * enumeration, pattern, minLength, maxLength, length e whiteSpace.
 */
final class GeradorDeLeiaute
{
    private const XS = 'http://www.w3.org/2001/XMLSchema';

    private const DS = 'http://www.w3.org/2000/09/xmldsig#';

    /** @var array<string, array<string, mixed>> */
    private array $tipos = [];

    /** @var array<string, array<string, mixed>> */
    private array $simples = [];

    /** @var array<string, string> */
    private array $raizes = [];

    private string $arquivoAtual = '';

    /**
     * @return array<string, mixed>
     */
    public function gerar(string $pasta): array
    {
        $this->tipos = [];
        $this->simples = [];
        $this->raizes = [];

        $arquivos = glob(rtrim($pasta, '/') . '/*.xsd') ?: [];
        sort($arquivos, SORT_STRING);
        $arquivos = array_values(array_filter($arquivos, static fn(string $a): bool => ! str_starts_with(basename($a), 'xmldsig')));

        if ($arquivos === []) {
            throw new RuntimeException("Nenhum XSD em {$pasta}.");
        }

        $namespace = null;
        $versao = null;

        foreach ($arquivos as $arquivo) {
            $this->arquivoAtual = basename($arquivo);
            $documento = $this->carregar($arquivo);
            $raiz = $documento->documentElement;

            if (! $raiz instanceof DOMElement || ! $this->ehXs($raiz, 'schema')) {
                throw $this->naoSuportado($raiz ?? $documento, 'a raiz do arquivo não é xs:schema');
            }

            $alvo = $raiz->getAttribute('targetNamespace');
            $namespace ??= $alvo;
            if ($alvo !== $namespace) {
                throw $this->naoSuportado($raiz, "targetNamespace {$alvo} difere de {$namespace}");
            }

            if (preg_match('/^DPS_v(\d+\.\d+)\.xsd$/', basename($arquivo), $m) === 1) {
                $versao = $m[1];
            }

            $this->lerSchema($raiz, $pasta);
        }

        if ($versao === null) {
            throw new RuntimeException("Não achei DPS_vX.Y.xsd em {$pasta} para determinar a versão.");
        }

        ksort($this->tipos, SORT_STRING);
        ksort($this->simples, SORT_STRING);
        ksort($this->raizes, SORT_STRING);

        return [
            'versao' => $versao,
            'pacote' => basename(rtrim($pasta, '/')),
            'namespace' => (string) $namespace,
            'raizes' => $this->raizes,
            'tipos' => $this->tipos,
            'simples' => $this->simples,
        ];
    }

    /**
     * Texto do arquivo PHP, estável byte a byte.
     *
     * @param  array<string, mixed>  $metadados
     */
    public function exportar(array $metadados): string
    {
        return "<?php\n\n// Gerado por tools/gerar-leiaute a partir de resources/xsd/" . (is_string($metadados['pacote'] ?? null) ? $metadados['pacote'] : '?') . ". Não edite: rode `composer gerar-leiautes`.\n\ndeclare(strict_types=1);\n\nreturn " . $this->exportarValor($metadados, 0) . ";\n";
    }

    private function carregar(string $arquivo): DOMDocument
    {
        $conteudo = (string) file_get_contents($arquivo);
        $documento = new DOMDocument();
        $anterior = libxml_use_internal_errors(true);

        try {
            if (! $documento->loadXML($conteudo, LIBXML_NONET)) {
                throw new RuntimeException("XSD inválido: {$arquivo}.");
            }
        } finally {
            libxml_clear_errors();
            libxml_use_internal_errors($anterior);
        }

        return $documento;
    }

    private function lerSchema(DOMElement $schema, string $pasta): void
    {
        foreach ($this->filhos($schema) as $no) {
            switch ($this->nomeXs($no)) {
                case 'include':
                    $local = $no->getAttribute('schemaLocation');
                    if ($local === '' || ! is_file(rtrim($pasta, '/') . '/' . $local)) {
                        throw $this->naoSuportado($no, "include aponta para arquivo ausente ({$local})");
                    }
                    break;
                case 'import':
                    if ($no->getAttribute('namespace') !== self::DS) {
                        throw $this->naoSuportado($no, 'import de namespace diferente do xmldsig');
                    }
                    break;
                case 'element':
                    $this->lerRaiz($no);
                    break;
                case 'complexType':
                    $nome = $this->exigirAtributo($no, 'name');
                    $this->registrarTipo($nome, $this->lerTipoComplexo($no, $nome), $no);
                    break;
                case 'simpleType':
                    $nome = $this->exigirAtributo($no, 'name');
                    $this->registrarSimples($nome, $this->lerTipoSimples($no), $no);
                    break;
                default:
                    throw $this->naoSuportado($no, 'elemento de primeiro nível não suportado');
            }
        }
    }

    private function lerRaiz(DOMElement $elemento): void
    {
        $this->apenasAtributos($elemento, ['name', 'type']);
        $nome = $this->exigirAtributo($elemento, 'name');
        $tipo = $this->tipoDoElemento($elemento, $nome);

        if (isset($this->raizes[$nome]) && $this->raizes[$nome] !== $tipo) {
            throw $this->naoSuportado($elemento, "raiz {$nome} definida com dois tipos");
        }

        $this->raizes[$nome] = $tipo;
    }

    /**
     * @return array<string, mixed>
     */
    private function lerTipoComplexo(DOMElement $tipo, string $nome): array
    {
        $this->apenasAtributos($tipo, ['name']);
        $elementos = [];
        $atributos = [];
        $particulaVista = false;

        foreach ($this->filhos($tipo) as $no) {
            switch ($this->nomeXs($no)) {
                case 'sequence':
                case 'choice':
                    if ($particulaVista) {
                        throw $this->naoSuportado($no, 'mais de uma partícula no mesmo tipo');
                    }
                    $particulaVista = true;
                    $grupo = $this->lerGrupo($no, $nome);
                    $elementos = $grupo['tipo'] === 'sequence' && $grupo['min'] === 1 && $grupo['max'] === 1
                        ? $grupo['itens']
                        : [$this->embrulhar($grupo)];
                    break;
                case 'attribute':
                    $atributos[] = $this->lerAtributo($no, $nome);
                    break;
                default:
                    throw $this->naoSuportado($no, 'construção de complexType não suportada');
            }
        }

        return ['elementos' => $elementos, 'atributos' => $atributos];
    }

    /**
     * @return array<string, mixed>
     */
    private function lerParticula(DOMElement $no, string $contexto): array
    {
        return $this->embrulhar($this->lerGrupo($no, $contexto));
    }

    /**
     * @return array{tipo: string, min: int, max: int|null, itens: list<array<string, mixed>>}
     */
    private function lerGrupo(DOMElement $no, string $contexto): array
    {
        $tipo = $this->nomeXs($no);
        $this->apenasAtributos($no, ['minOccurs', 'maxOccurs']);
        $itens = [];

        foreach ($this->filhos($no) as $filho) {
            $itens[] = match ($this->nomeXs($filho)) {
                'element' => $this->lerElemento($filho, $contexto),
                'sequence', 'choice' => $this->lerParticula($filho, $contexto),
                default => throw $this->naoSuportado($filho, 'construção dentro de ' . $tipo . ' não suportada'),
            };
        }

        return ['tipo' => $tipo, 'min' => $this->minimo($no), 'max' => $this->maximo($no), 'itens' => $itens];
    }

    /**
     * @param  array{tipo: string, min: int, max: int|null, itens: list<array<string, mixed>>}  $grupo
     * @return array<string, mixed>
     */
    private function embrulhar(array $grupo): array
    {
        return $grupo['tipo'] === 'sequence'
            ? ['sequencia' => ['min' => $grupo['min'], 'max' => $grupo['max'], 'itens' => $grupo['itens']]]
            : ['escolha' => ['min' => $grupo['min'], 'max' => $grupo['max'], 'opcoes' => $grupo['itens']]];
    }

    /**
     * @return array<string, mixed>
     */
    private function lerElemento(DOMElement $elemento, string $contexto): array
    {
        $this->apenasAtributos($elemento, ['name', 'type', 'ref', 'minOccurs', 'maxOccurs']);
        $min = $this->minimo($elemento);
        $max = $this->maximo($elemento);

        if ($elemento->hasAttribute('ref')) {
            if ($elemento->hasAttribute('name') || $elemento->hasAttribute('type') || $this->filhos($elemento) !== []) {
                throw $this->naoSuportado($elemento, 'element com ref e outros atributos');
            }
            $referencia = $this->qualificar($elemento, $elemento->getAttribute('ref'));
            $local = substr($referencia, (int) strpos($referencia, ':') + 1);

            return ['nome' => $local, 'ref' => $referencia, 'min' => $min, 'max' => $max];
        }

        $nome = $this->exigirAtributo($elemento, 'name');

        return ['nome' => $nome, 'tipo' => $this->tipoDoElemento($elemento, $contexto . '.' . $nome), 'min' => $min, 'max' => $max];
    }

    /**
     * Devolve o nome do tipo; tipo anônimo vira entrada própria com nome `Pai.elemento`.
     */
    private function tipoDoElemento(DOMElement $elemento, string $nomeSintetico): string
    {
        $anonimos = array_values(array_filter($this->filhos($elemento), fn(DOMElement $f): bool => in_array($this->nomeXs($f), ['complexType', 'simpleType'], true)));
        $outros = array_filter($this->filhos($elemento), fn(DOMElement $f): bool => ! in_array($this->nomeXs($f), ['complexType', 'simpleType'], true));

        if ($outros !== []) {
            throw $this->naoSuportado($elemento, 'filho de element não suportado');
        }

        if ($elemento->hasAttribute('type')) {
            if ($anonimos !== []) {
                throw $this->naoSuportado($elemento, 'element com type e tipo anônimo');
            }

            return $this->qualificar($elemento, $elemento->getAttribute('type'));
        }

        if (count($anonimos) !== 1) {
            throw $this->naoSuportado($elemento, 'element sem type e sem tipo anônimo único (xs:anyType não é suportado)');
        }

        $anonimo = $anonimos[0];
        if ($this->nomeXs($anonimo) === 'complexType') {
            $this->registrarTipo($nomeSintetico, $this->lerTipoComplexo($anonimo, $nomeSintetico), $anonimo);
        } else {
            $this->registrarSimples($nomeSintetico, $this->lerTipoSimples($anonimo), $anonimo);
        }

        return $nomeSintetico;
    }

    /**
     * @return array<string, mixed>
     */
    private function lerAtributo(DOMElement $atributo, string $contexto): array
    {
        $this->apenasAtributos($atributo, ['name', 'type', 'use']);
        $nome = $this->exigirAtributo($atributo, 'name');
        $uso = $atributo->hasAttribute('use') ? $atributo->getAttribute('use') : 'optional';
        if (! in_array($uso, ['required', 'optional'], true)) {
            throw $this->naoSuportado($atributo, "use={$uso} não suportado");
        }

        return ['nome' => $nome, 'tipo' => $this->tipoDoElemento($atributo, $contexto . '@' . $nome), 'uso' => $uso];
    }

    /**
     * @return array<string, mixed>
     */
    private function lerTipoSimples(DOMElement $tipo): array
    {
        $this->apenasAtributos($tipo, ['name']);
        $restricoes = $this->filhos($tipo);

        if (count($restricoes) !== 1 || $this->nomeXs($restricoes[0]) !== 'restriction') {
            throw $this->naoSuportado($tipo, 'simpleType que não é uma única restriction (list/union não são suportados)');
        }

        $restricao = $restricoes[0];
        $this->apenasAtributos($restricao, ['base']);
        $dados = [
            'base' => $this->qualificar($restricao, $this->exigirAtributo($restricao, 'base')),
            'padroes' => [],
            'enum' => null,
            'min' => null,
            'max' => null,
            'tamanho' => null,
            'espaco' => null,
        ];

        foreach ($this->filhos($restricao) as $faceta) {
            $nome = $this->nomeXs($faceta);
            $this->apenasAtributos($faceta, ['value']);
            $valor = $faceta->getAttribute('value');

            switch ($nome) {
                case 'enumeration':
                    $dados['enum'] ??= [];
                    $dados['enum'][] = $valor;
                    break;
                case 'pattern':
                    $dados['padroes'][] = $valor;
                    break;
                case 'minLength':
                    $dados['min'] = $this->inteiro($faceta, $valor);
                    break;
                case 'maxLength':
                    $dados['max'] = $this->inteiro($faceta, $valor);
                    break;
                case 'length':
                    $dados['tamanho'] = $this->inteiro($faceta, $valor);
                    break;
                case 'whiteSpace':
                    $dados['espaco'] = $valor;
                    break;
                default:
                    throw $this->naoSuportado($faceta, "faceta {$nome} não suportada");
            }
        }

        return $dados;
    }

    /**
     * @param  array<string, mixed>  $dados
     */
    private function registrarTipo(string $nome, array $dados, DOMElement $no): void
    {
        if (isset($this->tipos[$nome]) && $this->tipos[$nome] !== $dados) {
            throw $this->naoSuportado($no, "tipo complexo {$nome} definido duas vezes com conteúdos diferentes");
        }
        $this->tipos[$nome] = $dados;
    }

    /**
     * @param  array<string, mixed>  $dados
     */
    private function registrarSimples(string $nome, array $dados, DOMElement $no): void
    {
        if (isset($this->simples[$nome]) && $this->simples[$nome] !== $dados) {
            throw $this->naoSuportado($no, "tipo simples {$nome} definido duas vezes com conteúdos diferentes");
        }
        $this->simples[$nome] = $dados;
    }

    private function minimo(DOMElement $no): int
    {
        return $no->hasAttribute('minOccurs') ? $this->inteiro($no, $no->getAttribute('minOccurs')) : 1;
    }

    /** `null` = unbounded. */
    private function maximo(DOMElement $no): ?int
    {
        if (! $no->hasAttribute('maxOccurs')) {
            return 1;
        }

        $valor = $no->getAttribute('maxOccurs');

        return $valor === 'unbounded' ? null : $this->inteiro($no, $valor);
    }

    private function inteiro(DOMElement $no, string $valor): int
    {
        if (preg_match('/^\d+$/', $valor) !== 1) {
            throw $this->naoSuportado($no, "valor inteiro esperado, veio '{$valor}'");
        }

        return (int) $valor;
    }

    private function exigirAtributo(DOMElement $no, string $nome): string
    {
        if (! $no->hasAttribute($nome) || $no->getAttribute($nome) === '') {
            throw $this->naoSuportado($no, "atributo {$nome} ausente");
        }

        return $no->getAttribute($nome);
    }

    /**
     * @param  list<string>  $permitidos
     */
    private function apenasAtributos(DOMElement $no, array $permitidos): void
    {
        foreach ($no->attributes ?? [] as $atributo) {
            if (! in_array($atributo->nodeName, $permitidos, true) && ! str_starts_with($atributo->nodeName, 'xmlns')) {
                throw $this->naoSuportado($no, "atributo {$atributo->nodeName} não suportado em " . $no->localName);
            }
        }
    }

    /**
     * `xs:string` → `xs:string`, `ds:Signature` → `ds:Signature`, sem prefixo (namespace do alvo) → nome puro.
     */
    private function qualificar(DOMElement $contexto, string $nome): string
    {
        if (! str_contains($nome, ':')) {
            return $nome;
        }

        [$prefixo, $local] = explode(':', $nome, 2);
        $uri = $contexto->lookupNamespaceUri($prefixo);

        return match ($uri) {
            self::XS => 'xs:' . $local,
            self::DS => 'ds:' . $local,
            default => throw $this->naoSuportado($contexto, "prefixo de namespace desconhecido em {$nome}"),
        };
    }

    /**
     * @return list<DOMElement>
     */
    private function filhos(DOMElement $no): array
    {
        $lista = [];
        foreach ($no->childNodes as $filho) {
            if ($filho instanceof DOMElement && ! $this->ehXs($filho, 'annotation')) {
                $lista[] = $filho;
            }
        }

        return $lista;
    }

    private function ehXs(DOMNode $no, string $nome): bool
    {
        return $no instanceof DOMElement && $no->namespaceURI === self::XS && $no->localName === $nome;
    }

    private function nomeXs(DOMElement $no): string
    {
        if ($no->namespaceURI !== self::XS) {
            throw $this->naoSuportado($no, 'elemento fora do namespace XMLSchema');
        }

        return (string) $no->localName;
    }

    private function naoSuportado(DOMNode $no, string $motivo): RuntimeException
    {
        $nome = $no instanceof DOMElement ? ($no->localName ?? $no->nodeName) : $no->nodeName;
        $linha = $no->getLineNo();

        return new RuntimeException("XSD não suportado em {$this->arquivoAtual}:{$linha} <{$nome}>: {$motivo}.");
    }

    private function exportarValor(mixed $valor, int $nivel): string
    {
        if ($valor === null) {
            return 'null';
        }

        if (is_bool($valor)) {
            return $valor ? 'true' : 'false';
        }

        if (is_int($valor)) {
            return (string) $valor;
        }

        if (is_string($valor)) {
            return "'" . str_replace(['\\', "'"], ['\\\\', "\\'"], $valor) . "'";
        }

        if (! is_array($valor)) {
            throw new RuntimeException('Valor não exportável: ' . get_debug_type($valor));
        }

        if ($valor === []) {
            return '[]';
        }

        $lista = array_is_list($valor);
        $escalares = array_filter($valor, static fn(mixed $v): bool => ! is_array($v)) === $valor;

        if ($escalares) {
            $linha = '[' . implode(', ', array_map(fn(mixed $v, int|string $k): string => ($lista ? '' : $this->exportarValor((string) $k, 0) . ' => ') . $this->exportarValor($v, 0), $valor, array_keys($valor))) . ']';
            if (strlen($linha) <= 110) {
                return $linha;
            }
        }

        $indentacao = str_repeat('    ', $nivel + 1);
        $linhas = [];
        foreach ($valor as $chave => $item) {
            $linhas[] = $indentacao . ($lista ? '' : $this->exportarValor((string) $chave, 0) . ' => ') . $this->exportarValor($item, $nivel + 1) . ',';
        }

        return "[\n" . implode("\n", $linhas) . "\n" . str_repeat('    ', $nivel) . ']';
    }
}
