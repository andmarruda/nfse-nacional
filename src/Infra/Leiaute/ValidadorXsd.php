<?php

declare(strict_types=1);

namespace Andmarruda\NfseNacional\Infra\Leiaute;

use Andmarruda\NfseNacional\Dominio\Contratos\Leiaute;
use Andmarruda\NfseNacional\Dominio\Erros\XmlForaDoSchema;
use Andmarruda\NfseNacional\Infra\Xml\LeitorXml;
use DOMDocument;
use DOMElement;
use DOMXPath;
use LibXMLError;

/**
 * Valida o XML contra o XSD do leiaute e traduz os erros do libxml para português, com o caminho
 * do campo e o leiaute citado (A-16: `E1235` quase sempre é leiaute errado para o ambiente).
 */
final class ValidadorXsd
{
    private const MAXIMO_DE_ERROS = 10;

    public function __construct(private readonly LeitorXml $leitor = new LeitorXml()) {}

    /**
     * @throws XmlForaDoSchema
     */
    public function validar(string $xml, Leiaute $leiaute, string $raiz): void
    {
        $documento = $this->leitor->carregar($xml);
        $arquivo = $leiaute->arquivoXsd($raiz);

        $anterior = libxml_use_internal_errors(true);
        libxml_clear_errors();

        try {
            $valido = $documento->schemaValidate($arquivo);
            $erros = libxml_get_errors();
        } finally {
            libxml_clear_errors();
            libxml_use_internal_errors($anterior);
        }

        if ($valido) {
            return;
        }

        // O XSD oficial 1.01 traz TSSerieDPS com `^…$`; em XSD âncoras são caracteres literais e
        // nada casa. Descartamos só esse falso negativo, conferindo o valor sem as âncoras.
        $erros = array_values(array_filter($erros, fn(LibXMLError $e): bool => ! $this->ehFalsoNegativoDeAncora($e)));
        if ($erros === []) {
            return;
        }

        $linhas = [];
        foreach (array_slice($erros, 0, self::MAXIMO_DE_ERROS) as $erro) {
            $linhas[] = '- ' . $this->traduzir($erro, $documento);
        }

        $mais = count($erros) > self::MAXIMO_DE_ERROS ? "\n(mais " . (count($erros) - self::MAXIMO_DE_ERROS) . ' erros omitidos)' : '';
        $dica = "\nConfira se o leiaute {$leiaute->versao()} é o aceito pelo ambiente de destino; leiaute errado costuma aparecer como campo inesperado (A-16).";

        throw new XmlForaDoSchema(
            "O XML não é válido no leiaute {$leiaute->versao()} (pacote {$leiaute->pacoteXsd()}):\n" . implode("\n", $linhas) . $mais . $dica,
            ['leiaute' => $leiaute->versao(), 'pacote' => $leiaute->pacoteXsd(), 'erros' => count($erros)],
        );
    }

    private function ehFalsoNegativoDeAncora(LibXMLError $erro): bool
    {
        if (preg_match("/The value '([^']*)' is not accepted by the pattern '(\^[^']*|[^']*\\$)'/", $erro->message, $m) !== 1) {
            return false;
        }

        $padrao = (string) preg_replace('/^\^|\$$/', '', $m[2]);

        return preg_match('/^(?:' . str_replace('/', '\/', $padrao) . ')$/D', $m[1]) === 1;
    }

    private function traduzir(LibXMLError $erro, DOMDocument $documento): string
    {
        $mensagem = trim($erro->message);
        $nome = null;
        if (preg_match("/^Element '(?:\{[^}]*\})?([^']+)'/", $mensagem, $m) === 1) {
            $nome = $m[1];
        }
        $campo = $nome === null ? '' : 'Campo ' . $this->caminho($documento, $nome) . ': ';
        $resto = (string) preg_replace("/^Element '[^']*'(?:, attribute '([^']*)')?: /", '', $mensagem);
        $atributo = preg_match("/attribute '([^']*)'/", $mensagem, $a) === 1 ? "atributo {$a[1]}: " : '';

        $traducao = match (true) {
            str_contains($mensagem, 'No matching global declaration') => 'a raiz do XML não existe neste leiaute',
            preg_match("/The attribute '([^']*)' is required but missing/", $resto, $x) === 1 => "o atributo {$x[1]} é obrigatório e está ausente",
            preg_match("/The attribute '([^']*)' is not allowed/", $resto, $x) === 1 => "o atributo {$x[1]} não é permitido aqui",
            str_contains($resto, 'Missing child element') => 'faltam elementos obrigatórios. ' . $this->esperado($resto),
            str_contains($resto, 'This element is not expected') => 'elemento inesperado neste ponto (ordem errada, campo que não existe no leiaute ou campo repetido). ' . $this->esperado($resto),
            str_contains($resto, 'Character content other than whitespace') => 'tem texto onde só deveria haver outros elementos',
            str_contains($resto, 'is not an element of the set') => $atributo . 'valor fora dos permitidos ' . $this->extrair($resto, '/The value (\'[^\']*\') is not an element of the set \{([^}]*)\}/', 'valor %s; permitidos: %s'),
            str_contains($resto, "[facet 'pattern']") => $atributo . 'formato inválido. ' . $this->extrair($resto, '/The value (\'[^\']*\') is not accepted by the pattern \'([^\']*)\'/', 'valor %s não atende ao padrão %s'),
            str_contains($resto, "[facet 'maxLength']") => $atributo . 'texto longo demais. ' . $this->extrair($resto, '/length of \'(\d+)\'; this exceeds the allowed maximum length of \'(\d+)\'/', 'tem %s caracteres, o máximo é %s'),
            str_contains($resto, "[facet 'minLength']") => $atributo . 'texto curto demais. ' . $this->extrair($resto, '/length of \'(\d+)\'; this underruns the allowed minimum length of \'(\d+)\'/', 'tem %s caracteres, o mínimo é %s'),
            str_contains($resto, "[facet 'length']") => $atributo . 'tamanho diferente do exigido. ' . $resto,
            str_contains($resto, 'is not a valid value of the atomic type') => $atributo . 'valor inválido para o tipo do campo',
            default => $resto,
        };

        return $campo . $traducao . ($erro->line > 0 ? " (linha {$erro->line})" : '');
    }

    private function esperado(string $texto): string
    {
        if (preg_match('/Expected is (?:one of )?\( ?(.*?) ?\)\./', $texto, $m) !== 1) {
            return '';
        }

        $nomes = array_map(static fn(string $n): string => (string) preg_replace('/^\{[^}]*\}/', '', trim($n)), explode(',', $m[1]));

        return 'Esperado: ' . implode(', ', $nomes) . '.';
    }

    private function extrair(string $texto, string $regex, string $modelo): string
    {
        if (preg_match($regex, $texto, $m) !== 1) {
            return $texto;
        }

        return sprintf($modelo, $m[1], $m[2]);
    }

    /**
     * Caminho do primeiro elemento com esse nome, `infDPS.serv.cServ.xDescServ`; sem a raiz.
     */
    private function caminho(DOMDocument $documento, string $nome): string
    {
        $xpath = new DOMXPath($documento);
        $nos = $xpath->query('//*[local-name()="' . str_replace('"', '', $nome) . '"]');
        $no = $nos === false ? null : $nos->item(0);

        if (! $no instanceof DOMElement) {
            return $nome;
        }

        $partes = [];
        for ($atual = $no->parentNode === null ? null : $no; $atual instanceof DOMElement; $atual = $atual->parentNode instanceof DOMElement ? $atual->parentNode : null) {
            if ($atual->parentNode instanceof DOMElement) {
                array_unshift($partes, $atual->localName);
            }
        }

        return $partes === [] ? $nome : implode('.', $partes);
    }
}
