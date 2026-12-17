<?php

declare(strict_types=1);

namespace Andmarruda\NfseNacional\Dominio\Certificado;

use Andmarruda\NfseNacional\Dominio\Erros\ErroDeValidacao;
use Andmarruda\NfseNacional\Dominio\Valores\Inscricao;

/**
 * Extrai CNPJ ou CPF do titular de um certificado ICP-Brasil.
 *
 * Fontes, em ordem: OID 2.16.76.1.3.3 (CNPJ da pessoa jurídica) e 2.16.76.1.3.1 (dados da pessoa
 * física: 8 posições de nascimento seguidas do CPF) no `subjectAltName`; e, como reserva, o CN no
 * formato `NOME:DOCUMENTO`. O PHP não expõe `otherName`, então o DER é lido diretamente.
 */
final class TitularIcpBrasil
{
    private const OID_CNPJ = "\x06\x05\x60\x4c\x01\x03\x03";

    private const OID_PESSOA_FISICA = "\x06\x05\x60\x4c\x01\x03\x01";

    public static function extrair(string $der, string $nomeComum): ?Inscricao
    {
        $cnpj = self::valorDoOid($der, self::OID_CNPJ);
        if ($cnpj !== null) {
            $inscricao = self::tentar($cnpj);
            if ($inscricao !== null) {
                return $inscricao;
            }
        }

        $pessoaFisica = self::valorDoOid($der, self::OID_PESSOA_FISICA);
        if ($pessoaFisica !== null && strlen($pessoaFisica) >= 19) {
            $inscricao = self::tentar(substr($pessoaFisica, 8, 11));
            if ($inscricao !== null) {
                return $inscricao;
            }
        }

        if (preg_match('/:\s*([0-9A-Za-z.\/\-]{11,18})\s*$/', $nomeComum, $m) === 1) {
            return self::tentar($m[1]);
        }

        return null;
    }

    private static function tentar(string $texto): ?Inscricao
    {
        try {
            return Inscricao::de($texto);
        } catch (ErroDeValidacao) {
            return null;
        }
    }

    /**
     * Procura o OID e lê a string que o segue: `OID, [0] EXPLICIT { string }`.
     */
    private static function valorDoOid(string $der, string $oid): ?string
    {
        $posicao = strpos($der, $oid);
        if ($posicao === false) {
            return null;
        }

        $i = $posicao + strlen($oid);
        $explicito = self::lerTlv($der, $i);
        if ($explicito === null || ord($der[$i]) !== 0xA0) {
            return null;
        }

        $interno = self::lerTlv($der, $explicito['inicio']);
        if ($interno === null) {
            return null;
        }

        return substr($der, $interno['inicio'], $interno['tamanho']);
    }

    /**
     * @return array{inicio: int, tamanho: int}|null
     */
    private static function lerTlv(string $der, int $posicao): ?array
    {
        if ($posicao + 2 > strlen($der)) {
            return null;
        }

        $tamanho = ord($der[$posicao + 1]);
        $inicio = $posicao + 2;

        if ($tamanho & 0x80) {
            $bytes = $tamanho & 0x7F;
            if ($bytes < 1 || $bytes > 3 || $inicio + $bytes > strlen($der)) {
                return null;
            }
            $tamanho = 0;
            for ($b = 0; $b < $bytes; $b++) {
                $tamanho = ($tamanho << 8) | ord($der[$inicio + $b]);
            }
            $inicio += $bytes;
        }

        if ($inicio + $tamanho > strlen($der)) {
            return null;
        }

        return ['inicio' => $inicio, 'tamanho' => $tamanho];
    }
}
