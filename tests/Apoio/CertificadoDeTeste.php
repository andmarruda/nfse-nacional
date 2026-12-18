<?php

declare(strict_types=1);

namespace Andmarruda\NfseNacional\Tests\Apoio;

use RuntimeException;

/**
 * Gera certificados autoassinados que imitam os campos ICP-Brasil, só para testes.
 * Nada é versionado: o par de chaves nasce na execução.
 */
final class CertificadoDeTeste
{
    private function __construct(
        public readonly string $pfx,
        public readonly string $senha,
        public readonly string $certificadoPem,
        public readonly string $chavePem,
    ) {}

    private static ?self $expirado = null;

    /**
     * Certificado já vencido. OpenSSL recente recusa validade negativa, então nasce com 0 dia e espera
     * o relógio passar. Gerado uma vez por processo.
     */
    public static function expirado(string $senha = 'senha-de-teste-123'): self
    {
        if (self::$expirado === null) {
            self::$expirado = self::gerar(senha: $senha, dias: 0);
            sleep(2);
        }

        return self::$expirado;
    }

    /**
     * @param  string  $documento  CNPJ (14) ou CPF (11), para o CN e para o OID
     * @param  bool  $comOid  inclui o OID ICP-Brasil no subjectAltName (senão só o CN)
     * @param  bool  $clientAuth  inclui "Autenticação do Cliente"
     * @param  int  $dias  validade a partir de agora
     */
    public static function gerar(
        string $documento = '11222333000181',
        string $senha = 'senha-de-teste-123',
        bool $comOid = true,
        bool $clientAuth = true,
        int $dias = 365,
        string $nome = 'EMPRESA TESTE LTDA',
    ): self {
        $cnf = (string) tempnam(sys_get_temp_dir(), 'nfse-cnf');
        $oid = strlen($documento) === 14 ? '2.16.76.1.3.3;UTF8:' . $documento : '2.16.76.1.3.1;UTF8:01011980' . $documento . '000000000000000';
        $eku = $clientAuth ? "extendedKeyUsage = clientAuth\n" : "extendedKeyUsage = emailProtection\n";
        $san = $comOid ? "subjectAltName = otherName:{$oid}\n" : '';

        file_put_contents($cnf, "[req]\ndistinguished_name = dn\nprompt = no\n[dn]\nCN = x\n[v3]\nbasicConstraints = CA:FALSE\nkeyUsage = digitalSignature,keyEncipherment\n{$eku}{$san}");

        try {
            $chave = openssl_pkey_new(['private_key_bits' => 2048, 'private_key_type' => OPENSSL_KEYTYPE_RSA, 'config' => $cnf]);
            if (! $chave instanceof \OpenSSLAsymmetricKey) {
                throw new RuntimeException('Falha ao gerar a chave de teste.');
            }

            $paraCsr = $chave; // openssl_csr_new recebe a chave por referência
            $csr = openssl_csr_new(['commonName' => $nome . ':' . $documento, 'organizationName' => 'ICP-Brasil'], $paraCsr, ['config' => $cnf, 'digest_alg' => 'sha256']);
            if (! $csr instanceof \OpenSSLCertificateSigningRequest) {
                throw new RuntimeException('Falha ao gerar o CSR de teste.');
            }

            $x509 = openssl_csr_sign($csr, null, $chave, $dias, ['config' => $cnf, 'x509_extensions' => 'v3', 'digest_alg' => 'sha256']);
            if (! $x509 instanceof \OpenSSLCertificate) {
                throw new RuntimeException('Falha ao assinar o certificado de teste.');
            }

            $pfx = '';
            $certificadoPem = '';
            $chavePem = '';
            openssl_pkcs12_export($x509, $pfx, $chave, $senha);
            openssl_x509_export($x509, $certificadoPem);
            openssl_pkey_export($chave, $chavePem, null, ['config' => $cnf]);

            if (! is_string($pfx) || ! is_string($certificadoPem) || ! is_string($chavePem)) {
                throw new RuntimeException('Falha ao exportar o certificado de teste.');
            }

            return new self($pfx, $senha, $certificadoPem, $chavePem);
        } finally {
            @unlink($cnf);
        }
    }
}
