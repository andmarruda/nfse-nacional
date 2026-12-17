<?php

declare(strict_types=1);

namespace Andmarruda\NfseNacional\Infra\Xml;

use Andmarruda\NfseNacional\Dominio\Erros\RespostaInesperada;
use DOMDocument;

/**
 * Lê XML vindo de fora com segurança: sem rede, sem entidades externas e sem `DOCTYPE` (SPEC-03).
 */
final class LeitorXml
{
    public const LIMITE_PADRAO = 10_485_760;

    public function __construct(private readonly int $limiteBytes = self::LIMITE_PADRAO) {}

    public function carregar(string $xml): DOMDocument
    {
        if (trim($xml) === '') {
            throw new RespostaInesperada('XML vazio.');
        }

        if (strlen($xml) > $this->limiteBytes) {
            throw new RespostaInesperada("XML maior que o limite de {$this->limiteBytes} bytes.");
        }

        // Rejeita DTD antes de qualquer parse: bloqueia entidades (inclusive "bilhão de risadas") e XXE.
        if (preg_match('/<!\s*(DOCTYPE|ENTITY)/i', $xml) === 1) {
            throw new RespostaInesperada('XML com DOCTYPE ou declaração de entidade não é aceito.');
        }

        $anterior = libxml_use_internal_errors(true);
        libxml_clear_errors();

        try {
            $documento = new DOMDocument();
            $documento->preserveWhiteSpace = true;
            $carregou = $documento->loadXML($xml, LIBXML_NONET | LIBXML_NOWARNING | LIBXML_NOERROR);

            if ($carregou === false || $documento->documentElement === null) {
                $erro = libxml_get_last_error();
                $detalhe = $erro === false ? 'documento vazio' : trim($erro->message);

                throw new RespostaInesperada('XML inválido: ' . $detalhe);
            }

            if ($documento->doctype !== null) {
                throw new RespostaInesperada('XML com DOCTYPE não é aceito.');
            }

            return $documento;
        } finally {
            libxml_clear_errors();
            libxml_use_internal_errors($anterior);
        }
    }
}
