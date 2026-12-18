<?php

declare(strict_types=1);

namespace Andmarruda\NfseNacional\Infra\Assinatura;

use Andmarruda\NfseNacional\Dominio\Assinatura\AlgoritmosDeAssinatura;
use Andmarruda\NfseNacional\Dominio\Assinatura\ResultadoDaVerificacao;
use Andmarruda\NfseNacional\Dominio\Certificado\Certificado;
use Andmarruda\NfseNacional\Dominio\Contratos\Assinador;
use Andmarruda\NfseNacional\Dominio\Erros\ErroDeValidacao;
use Andmarruda\NfseNacional\Dominio\Erros\NfseException;
use Andmarruda\NfseNacional\Dominio\Erros\RespostaInesperada;
use Andmarruda\NfseNacional\Infra\Xml\LeitorXml;
use DOMDocument;
use DOMElement;
use DOMNode;
use DOMXPath;
use SensitiveParameter;

/**
 * XMLDSIG enveloped com `ext-openssl` + DOM, sem dependência externa (ADR-0010).
 *
 * A `<Signature>` entra como irmã imediatamente posterior ao elemento assinado (`infDPS`,
 * `infPedReg`, `infNFSe`), sem prefixo de namespace (A-15).
 */
final class AssinadorXmlDsig implements Assinador
{
    public const NS = 'http://www.w3.org/2000/09/xmldsig#';

    private const ID_VALIDO = '/^[A-Za-z0-9_.\-]+$/';

    public function __construct(
        private readonly AlgoritmosDeAssinatura $algoritmos = new AlgoritmosDeAssinatura(),
        private readonly LeitorXml $leitor = new LeitorXml(),
    ) {}

    public function assinar(string $xml, string $idDoElemento, Certificado $certificado): string
    {
        $certificado->validarParaUso();

        if (preg_match(self::ID_VALIDO, $idDoElemento) !== 1) {
            throw new ErroDeValidacao('Id do elemento a assinar contém caracteres inválidos.');
        }

        $documento = $this->carregar($xml);
        $this->exigirSemPrefixo($documento);

        $alvo = $this->elementoPorId($documento, $idDoElemento);
        $pai = $alvo->parentNode;
        if (! $pai instanceof DOMElement) {
            throw new ErroDeValidacao('O elemento assinado não pode ser a raiz do documento: a assinatura fica ao lado dele.');
        }

        $xpath = $this->xpath($documento);
        if ($this->contar($xpath, './/ds:Signature', $alvo) !== 0 || $this->contar($xpath, 'following-sibling::ds:Signature', $alvo) !== 0) {
            throw new ErroDeValidacao("O elemento {$idDoElemento} já contém ou já tem assinatura.");
        }

        $digest = base64_encode(hash($this->hash($this->algoritmos->digest), $this->canonizar($alvo, $this->algoritmos), true));

        $assinatura = $documento->createElementNS(self::NS, 'Signature');
        $infoAssinada = $this->filho($documento, $assinatura, 'SignedInfo');
        $this->filho($documento, $infoAssinada, 'CanonicalizationMethod')->setAttribute('Algorithm', $this->algoritmos->canonicalizacao);
        $this->filho($documento, $infoAssinada, 'SignatureMethod')->setAttribute('Algorithm', $this->algoritmos->assinatura);

        $referencia = $this->filho($documento, $infoAssinada, 'Reference');
        $referencia->setAttribute('URI', '#' . $idDoElemento);
        $transformacoes = $this->filho($documento, $referencia, 'Transforms');
        $this->filho($documento, $transformacoes, 'Transform')->setAttribute('Algorithm', AlgoritmosDeAssinatura::ENVELOPED);
        $this->filho($documento, $transformacoes, 'Transform')->setAttribute('Algorithm', $this->algoritmos->canonicalizacao);
        $this->filho($documento, $referencia, 'DigestMethod')->setAttribute('Algorithm', $this->algoritmos->digest);
        $this->filho($documento, $referencia, 'DigestValue', $digest);

        $valor = $this->filho($documento, $assinatura, 'SignatureValue', '');
        $dadosDoCertificado = $this->filho($documento, $this->filho($documento, $assinatura, 'KeyInfo'), 'X509Data');
        $this->filho($documento, $dadosDoCertificado, 'X509Certificate', $this->certificadoEmBase64($certificado->certificadoPem()));

        // Inserção antes de canonizar: o SignedInfo herda o contexto de namespaces do documento final.
        $pai->insertBefore($assinatura, $alvo->nextSibling);

        $bytes = $this->canonizar($infoAssinada, $this->algoritmos);
        $assinado = $this->assinarBytes($bytes, $certificado);
        $valor->nodeValue = base64_encode($assinado);

        $saida = $documento->saveXML($documento->documentElement);

        return $saida === false ? throw new ErroDeValidacao('Não foi possível serializar o XML assinado.') : $saida;
    }

    public function verificar(string $xml): ResultadoDaVerificacao
    {
        try {
            $documento = $this->leitor->carregar($xml);
        } catch (RespostaInesperada $e) {
            return ResultadoDaVerificacao::invalida($e->getMessage());
        }

        $xpath = $this->xpath($documento);
        $assinaturas = $xpath->query('//ds:Signature');
        if ($assinaturas === false || $assinaturas->length === 0) {
            return ResultadoDaVerificacao::invalida('O XML não contém assinatura.');
        }

        $ids = [];
        $certificadoPem = null;

        foreach ($assinaturas as $assinatura) {
            if (! $assinatura instanceof DOMElement) {
                continue;
            }

            $resultado = $this->verificarAssinatura($documento, $xpath, $assinatura);
            if (! $resultado->valida) {
                return $resultado;
            }

            array_push($ids, ...$resultado->idsAssinados);
            $certificadoPem ??= $resultado->certificadoPem;
        }

        return ResultadoDaVerificacao::valida($ids, $certificadoPem);
    }

    private function verificarAssinatura(DOMDocument $documento, DOMXPath $xpath, DOMElement $assinatura): ResultadoDaVerificacao
    {
        $infoAssinada = $this->unico($xpath, 'ds:SignedInfo', $assinatura);
        $referencias = $xpath->query('ds:Reference', $infoAssinada);
        if ($infoAssinada === null || $referencias === false || $referencias->length !== 1) {
            return ResultadoDaVerificacao::invalida('A assinatura deve ter exatamente uma referência.');
        }

        $referencia = $referencias->item(0);
        $metodoDeCanonicalizacao = $this->unico($xpath, 'ds:CanonicalizationMethod', $infoAssinada)?->getAttribute('Algorithm');
        $metodoDeAssinatura = $this->unico($xpath, 'ds:SignatureMethod', $infoAssinada)?->getAttribute('Algorithm');
        $valorDaAssinatura = $this->unico($xpath, 'ds:SignatureValue', $assinatura)?->textContent;
        $certificadoBase64 = $this->unico($xpath, 'ds:KeyInfo/ds:X509Data/ds:X509Certificate', $assinatura)?->textContent;

        if (! $referencia instanceof DOMElement || $metodoDeCanonicalizacao === null || $metodoDeAssinatura === null || $valorDaAssinatura === null || $certificadoBase64 === null) {
            return ResultadoDaVerificacao::invalida('Estrutura da assinatura incompleta.');
        }

        if (! in_array($metodoDeCanonicalizacao, AlgoritmosDeAssinatura::canonicalizacoes(), true)) {
            return ResultadoDaVerificacao::invalida("Canonicalização não aceita: {$metodoDeCanonicalizacao}.");
        }

        if (! in_array($metodoDeAssinatura, [AlgoritmosDeAssinatura::RSA_SHA1, AlgoritmosDeAssinatura::RSA_SHA256], true)) {
            return ResultadoDaVerificacao::invalida("Algoritmo de assinatura não aceito: {$metodoDeAssinatura}.");
        }

        $uri = $referencia->getAttribute('URI');
        if (! str_starts_with($uri, '#') || preg_match(self::ID_VALIDO, substr($uri, 1)) !== 1) {
            return ResultadoDaVerificacao::invalida('A referência deve apontar para um Id do próprio documento.');
        }

        $id = substr($uri, 1);
        $alvo = $this->elementoPorIdOuNulo($documento, $id);
        if (! $alvo instanceof DOMElement) {
            return ResultadoDaVerificacao::invalida("Id referenciado ausente ou duplicado: {$id}.");
        }

        $metodoDeDigest = $this->unico($xpath, 'ds:DigestMethod', $referencia)?->getAttribute('Algorithm');
        $digestInformado = $this->unico($xpath, 'ds:DigestValue', $referencia)?->textContent;
        if (! in_array($metodoDeDigest, [AlgoritmosDeAssinatura::SHA1, AlgoritmosDeAssinatura::SHA256], true) || $digestInformado === null) {
            return ResultadoDaVerificacao::invalida('Digest ausente ou com algoritmo não aceito.');
        }

        $transformacoes = $this->transformacoes($xpath, $referencia);
        if ($transformacoes === null) {
            return ResultadoDaVerificacao::invalida('Transformação não aceita na referência.');
        }

        $canonicalizacaoDoAlvo = $transformacoes['canonicalizacao'] ?? AlgoritmosDeAssinatura::C14N;
        $algoritmosDoAlvo = new AlgoritmosDeAssinatura(AlgoritmosDeAssinatura::RSA_SHA1, AlgoritmosDeAssinatura::SHA1, $canonicalizacaoDoAlvo);

        $bytesDoAlvo = $this->canonizar($alvo, $algoritmosDoAlvo, $transformacoes['enveloped']);
        $digestCalculado = hash($this->hash($metodoDeDigest), $bytesDoAlvo, true);
        $digestDecodificado = base64_decode(preg_replace('/\s+/', '', $digestInformado) ?? '', true);

        if ($digestDecodificado === false || ! hash_equals($digestCalculado, $digestDecodificado)) {
            return ResultadoDaVerificacao::invalida("O conteúdo de {$id} foi alterado depois de assinado (digest não confere).");
        }

        $pem = $this->base64ParaPem($certificadoBase64);
        $chavePublica = $pem === null ? false : openssl_pkey_get_public($pem);
        $assinaturaDecodificada = base64_decode(preg_replace('/\s+/', '', $valorDaAssinatura) ?? '', true);
        if ($pem === null || $chavePublica === false || $assinaturaDecodificada === false) {
            return ResultadoDaVerificacao::invalida('Certificado ou valor da assinatura ilegível.');
        }

        $canonicalizacaoDaInfo = new AlgoritmosDeAssinatura($metodoDeAssinatura, AlgoritmosDeAssinatura::SHA1, $metodoDeCanonicalizacao);
        $bytesDaInfo = $this->canonizar($infoAssinada, $canonicalizacaoDaInfo);
        $confere = openssl_verify($bytesDaInfo, $assinaturaDecodificada, $chavePublica, $this->algoritmoOpenssl($metodoDeAssinatura));

        if ($confere !== 1) {
            return ResultadoDaVerificacao::invalida('O valor da assinatura não confere com o certificado informado.');
        }

        return ResultadoDaVerificacao::valida([$id], $pem);
    }

    /**
     * @return array{canonicalizacao: ?string, enveloped: bool}|null `null` se houver transformação fora da lista
     */
    private function transformacoes(DOMXPath $xpath, DOMElement $referencia): ?array
    {
        $lista = $xpath->query('ds:Transforms/ds:Transform', $referencia);
        $canonicalizacao = null;
        $enveloped = false;

        if ($lista !== false) {
            foreach ($lista as $transformacao) {
                $algoritmo = $transformacao instanceof DOMElement ? $transformacao->getAttribute('Algorithm') : '';
                if ($algoritmo === AlgoritmosDeAssinatura::ENVELOPED) {
                    $enveloped = true;
                } elseif (in_array($algoritmo, AlgoritmosDeAssinatura::canonicalizacoes(), true)) {
                    $canonicalizacao = $algoritmo;
                } else {
                    return null;
                }
            }
        }

        return ['canonicalizacao' => $canonicalizacao, 'enveloped' => $enveloped];
    }

    private function canonizar(DOMNode $no, AlgoritmosDeAssinatura $algoritmos, bool $semAssinaturas = false): string
    {
        if ($semAssinaturas && $no instanceof DOMElement) {
            $no = $this->semAssinaturas($no);
        }

        $bytes = $no->C14N($algoritmos->exclusiva(), $algoritmos->comComentarios());

        return $bytes === false ? throw new ErroDeValidacao('Falha ao canonizar o XML.') : $bytes;
    }

    /**
     * Transformação "enveloped": cópia do elemento, em documento próprio, sem as `<Signature>`.
     * O contexto de namespaces herdado é preservado copiando as declarações dos ancestrais.
     */
    private function semAssinaturas(DOMElement $alvo): DOMElement
    {
        $xpath = $this->xpath($alvo->ownerDocument ?? throw new ErroDeValidacao('Elemento sem documento.'));
        if ($this->contar($xpath, './/ds:Signature', $alvo) === 0) {
            return $alvo;
        }

        $copia = new DOMDocument();
        $copia->preserveWhiteSpace = true;
        $raiz = $copia->importNode($alvo, true);
        $copia->appendChild($raiz);

        // Namespaces dos ancestrais que o elemento usa por herança.
        for ($ancestral = $alvo->parentNode; $ancestral instanceof DOMElement; $ancestral = $ancestral->parentNode) {
            foreach ((new DOMXPath($ancestral->ownerDocument ?? $copia))->query('namespace::*', $ancestral) ?: [] as $declaracao) {
                $prefixo = $declaracao->prefix === 'xmlns' ? $declaracao->localName : '';
                if ($declaracao->localName === 'xml' || ! $raiz instanceof DOMElement) {
                    continue;
                }
                $atributo = $prefixo === '' || $prefixo === null ? 'xmlns' : 'xmlns:' . $prefixo;
                if (! $raiz->hasAttribute($atributo)) {
                    $raiz->setAttributeNS('http://www.w3.org/2000/xmlns/', $atributo, (string) $declaracao->nodeValue);
                }
            }
        }

        $assinaturas = $this->xpath($copia)->query('.//ds:Signature', $raiz);
        if ($assinaturas !== false) {
            foreach (iterator_to_array($assinaturas) as $assinatura) {
                if ($assinatura instanceof DOMElement) {
                    $assinatura->parentNode?->removeChild($assinatura);
                }
            }
        }

        return $raiz instanceof DOMElement ? $raiz : $alvo;
    }

    private function assinarBytes(string $bytes, Certificado $certificado): string
    {
        $chave = openssl_pkey_get_private($certificado->chavePrivadaPem());
        if ($chave === false) {
            throw new ErroDeValidacao('A chave privada do certificado não pôde ser carregada para assinar.');
        }

        $assinatura = '';
        if (! openssl_sign($bytes, $assinatura, $chave, $this->algoritmoOpenssl($this->algoritmos->assinatura))) {
            throw new ErroDeValidacao('Falha ao assinar o XML com o certificado.');
        }

        return is_string($assinatura) ? $assinatura : throw new ErroDeValidacao('Falha ao assinar o XML com o certificado.');
    }

    private function algoritmoOpenssl(string $uri): int
    {
        return $uri === AlgoritmosDeAssinatura::RSA_SHA256 ? OPENSSL_ALGO_SHA256 : OPENSSL_ALGO_SHA1;
    }

    private function hash(string $uriDoDigest): string
    {
        return $uriDoDigest === AlgoritmosDeAssinatura::SHA256 ? 'sha256' : 'sha1';
    }

    private function carregar(string $xml): DOMDocument
    {
        try {
            return $this->leitor->carregar($xml);
        } catch (NfseException $e) {
            throw new ErroDeValidacao('XML a assinar inválido: ' . $e->getMessage(), previous: $e);
        }
    }

    private function exigirSemPrefixo(DOMDocument $documento): void
    {
        $comPrefixo = $this->xpath($documento)->query('//*[contains(name(), ":")]');

        if ($comPrefixo !== false && $comPrefixo->length > 0) {
            $nome = $comPrefixo->item(0)->nodeName ?? '?';

            throw new ErroDeValidacao("O XML usa prefixo de namespace ({$nome}), que a Sefin rejeita (E1228). Use namespace padrão.");
        }
    }

    private function elementoPorId(DOMDocument $documento, string $id): DOMElement
    {
        return $this->elementoPorIdOuNulo($documento, $id)
            ?? throw new ErroDeValidacao("Elemento com Id {$id} não encontrado, ou o Id aparece mais de uma vez.");
    }

    private function elementoPorIdOuNulo(DOMDocument $documento, string $id): ?DOMElement
    {
        if (preg_match(self::ID_VALIDO, $id) !== 1) {
            return null;
        }

        $encontrados = (new DOMXPath($documento))->query("//*[@Id='{$id}']");
        if ($encontrados === false || $encontrados->length !== 1) {
            return null;
        }

        $elemento = $encontrados->item(0);

        return $elemento instanceof DOMElement ? $elemento : null;
    }

    private function contar(DOMXPath $xpath, string $consulta, DOMNode $contexto): int
    {
        $nos = $xpath->query($consulta, $contexto);

        return $nos === false ? 0 : $nos->length;
    }

    private function xpath(DOMDocument $documento): DOMXPath
    {
        $xpath = new DOMXPath($documento);
        $xpath->registerNamespace('ds', self::NS);

        return $xpath;
    }

    private function unico(DOMXPath $xpath, string $consulta, ?DOMNode $contexto): ?DOMElement
    {
        if ($contexto === null) {
            return null;
        }

        $nos = $xpath->query($consulta, $contexto);
        $no = $nos === false || $nos->length !== 1 ? null : $nos->item(0);

        return $no instanceof DOMElement ? $no : null;
    }

    private function filho(DOMDocument $documento, DOMElement $pai, string $nome, ?string $texto = null): DOMElement
    {
        $elemento = $documento->createElementNS(self::NS, $nome);
        if ($texto !== null && $texto !== '') {
            $elemento->appendChild($documento->createTextNode($texto));
        }

        return $pai->appendChild($elemento) instanceof DOMElement ? $elemento : $elemento;
    }

    private function certificadoEmBase64(#[SensitiveParameter] string $pem): string
    {
        return (string) preg_replace('/-----[A-Z ]+-----|\s+/', '', $pem);
    }

    private function base64ParaPem(string $base64): ?string
    {
        $limpo = preg_replace('/\s+/', '', $base64) ?? '';
        if ($limpo === '' || base64_decode($limpo, true) === false) {
            return null;
        }

        return "-----BEGIN CERTIFICATE-----\n" . chunk_split($limpo, 64, "\n") . '-----END CERTIFICATE-----';
    }
}
