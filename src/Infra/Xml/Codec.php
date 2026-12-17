<?php

declare(strict_types=1);

namespace Andmarruda\NfseNacional\Infra\Xml;

use Andmarruda\NfseNacional\Dominio\Erros\ErroDeValidacao;
use Andmarruda\NfseNacional\Dominio\Erros\RespostaInesperada;

/**
 * GZip + Base64, o formato de todo XML trafegado nas APIs (`...XmlGZipB64`).
 * A leitura tem limite de tamanho descompactado para não estourar a memória com resposta corrompida ou maliciosa.
 */
final readonly class Codec
{
    public const LIMITE_PADRAO = 10_485_760; // 10 MiB descompactado

    public function __construct(private int $limiteDescompactado = self::LIMITE_PADRAO)
    {
        if ($limiteDescompactado < 1) {
            throw new ErroDeValidacao('O limite de descompactação precisa ser positivo.');
        }
    }

    public function compactar(string $xml): string
    {
        $comprimido = gzencode($xml, 9);
        if ($comprimido === false) {
            throw new RespostaInesperada('Falha ao compactar o XML em GZip.');
        }

        return base64_encode($comprimido);
    }

    public function descompactar(string $base64): string
    {
        $binario = base64_decode(trim($base64), true);
        if ($binario === false || $binario === '') {
            throw new RespostaInesperada('Conteúdo não é Base64 válido.');
        }

        $contexto = inflate_init(ZLIB_ENCODING_GZIP);
        if ($contexto === false) {
            throw new RespostaInesperada('Falha ao iniciar a descompactação GZip.');
        }

        $saida = '';
        // inflate_add avisa (E_WARNING) em dado corrompido; vira RespostaInesperada em vez de ruído.
        set_error_handler(static fn(): bool => true);
        try {
            foreach (str_split($binario, 8192) as $parte) {
                $pedaco = inflate_add($contexto, $parte);
                if ($pedaco === false) {
                    throw new RespostaInesperada('Conteúdo não é GZip válido ou está corrompido.');
                }
                $saida .= $pedaco;
                if (strlen($saida) > $this->limiteDescompactado) {
                    throw new RespostaInesperada(
                        "O conteúdo descompactado excede o limite de {$this->limiteDescompactado} bytes.",
                    );
                }
            }
        } finally {
            restore_error_handler();
        }

        if (inflate_get_status($contexto) !== ZLIB_STREAM_END) {
            throw new RespostaInesperada('Conteúdo GZip incompleto.');
        }

        return $saida;
    }
}
