<?php

declare(strict_types=1);

namespace Andmarruda\NfseNacional\Dominio\Assinatura;

use Andmarruda\NfseNacional\Dominio\Erros\ErroDeConfiguracao;

/**
 * Conjunto de algoritmos de uma assinatura XMLDSIG (ADR-0010). Só combinações conhecidas.
 */
final readonly class AlgoritmosDeAssinatura
{
    public const C14N = 'http://www.w3.org/TR/2001/REC-xml-c14n-20010315';

    public const C14N_COM_COMENTARIOS = 'http://www.w3.org/TR/2001/REC-xml-c14n-20010315#WithComments';

    public const EXC_C14N = 'http://www.w3.org/2001/10/xml-exc-c14n#';

    public const EXC_C14N_COM_COMENTARIOS = 'http://www.w3.org/2001/10/xml-exc-c14n#WithComments';

    public const ENVELOPED = 'http://www.w3.org/2000/09/xmldsig#enveloped-signature';

    public const RSA_SHA1 = 'http://www.w3.org/2000/09/xmldsig#rsa-sha1';

    public const RSA_SHA256 = 'http://www.w3.org/2001/04/xmldsig-more#rsa-sha256';

    public const SHA1 = 'http://www.w3.org/2000/09/xmldsig#sha1';

    public const SHA256 = 'http://www.w3.org/2001/04/xmlenc#sha256';

    public function __construct(
        public string $assinatura = self::RSA_SHA1,
        public string $digest = self::SHA1,
        public string $canonicalizacao = self::C14N,
    ) {
        if (! in_array($assinatura, [self::RSA_SHA1, self::RSA_SHA256], true)) {
            throw new ErroDeConfiguracao("Algoritmo de assinatura não suportado: {$assinatura}.");
        }

        if (! in_array($digest, [self::SHA1, self::SHA256], true)) {
            throw new ErroDeConfiguracao("Algoritmo de digest não suportado: {$digest}.");
        }

        if (! in_array($canonicalizacao, self::canonicalizacoes(), true)) {
            throw new ErroDeConfiguracao("Canonicalização não suportada: {$canonicalizacao}.");
        }
    }

    /**
     * Perfil padrão: o único com aceitação da Sefin comprovada em campo para a DPS (ADR-0010).
     */
    public static function padrao(): self
    {
        return self::perfil('sha1');
    }

    /**
     * @param  string  $nome  `sha1` (padrão), `sha256` ou `sha256-exc` (o que a Sefin usa na NFS-e)
     */
    public static function perfil(string $nome): self
    {
        return match ($nome) {
            'sha1' => new self(self::RSA_SHA1, self::SHA1, self::C14N),
            'sha256' => new self(self::RSA_SHA256, self::SHA256, self::C14N),
            'sha256-exc' => new self(self::RSA_SHA256, self::SHA256, self::EXC_C14N_COM_COMENTARIOS),
            default => throw new ErroDeConfiguracao("Perfil de assinatura desconhecido: {$nome}. Use sha1, sha256 ou sha256-exc."),
        };
    }

    /**
     * @return list<string>
     */
    public static function canonicalizacoes(): array
    {
        return [self::C14N, self::C14N_COM_COMENTARIOS, self::EXC_C14N, self::EXC_C14N_COM_COMENTARIOS];
    }

    public function exclusiva(): bool
    {
        return $this->canonicalizacao === self::EXC_C14N || $this->canonicalizacao === self::EXC_C14N_COM_COMENTARIOS;
    }

    public function comComentarios(): bool
    {
        return $this->canonicalizacao === self::C14N_COM_COMENTARIOS || $this->canonicalizacao === self::EXC_C14N_COM_COMENTARIOS;
    }
}
