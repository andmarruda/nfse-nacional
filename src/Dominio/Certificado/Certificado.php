<?php

declare(strict_types=1);

namespace Andmarruda\NfseNacional\Dominio\Certificado;

use Andmarruda\NfseNacional\Dominio\Erros\CertificadoInvalido;
use Andmarruda\NfseNacional\Dominio\Erros\ErroDeValidacao;
use Andmarruda\NfseNacional\Dominio\Valores\Inscricao;
use Closure;
use DateTimeImmutable;
use DateTimeZone;
use JsonSerializable;
use LogicException;

/**
 * Certificado ICP-Brasil A1 (arquivo) do emitente: certificado, chave privada e cadeia.
 *
 * A chave privada nunca aparece em `__toString`, `__debugInfo`, `jsonSerialize`, `var_export`,
 * serialização ou mensagem de exceção (FF-09): fica dentro de um `Closure`, que o PHP não exporta.
 */
final class Certificado implements JsonSerializable
{
    /**
     * @param  Closure(): string  $chavePem
     * @param  list<string>  $cadeiaPem
     */
    private function __construct(
        private readonly string $certificadoPem,
        private readonly Closure $chavePem,
        private readonly array $cadeiaPem,
        private readonly ?Inscricao $titular,
        private readonly string $nome,
        private readonly DateTimeImmutable $validoDe,
        private readonly DateTimeImmutable $validoAte,
        private readonly bool $autenticacaoDeCliente,
    ) {}

    public static function dePfx(string $conteudo, #[\SensitiveParameter] string $senha): self
    {
        if (! function_exists('openssl_pkcs12_read')) {
            throw new CertificadoInvalido('A extensão openssl do PHP é necessária.');
        }

        while (openssl_error_string() !== false) {
            // limpa a fila de erros do OpenSSL
        }

        $lido = [];
        if (@openssl_pkcs12_read($conteudo, $lido, $senha) === false) {
            throw new CertificadoInvalido(self::explicarFalhaDoPfx());
        }

        $lido = is_array($lido) ? $lido : [];
        $certificado = $lido['cert'] ?? null;
        $chave = $lido['pkey'] ?? null;
        if (! is_string($certificado) || $certificado === '') {
            throw new CertificadoInvalido('O arquivo PFX não contém certificado.');
        }
        if (! is_string($chave) || $chave === '') {
            throw new CertificadoInvalido('O arquivo PFX não contém chave privada.');
        }

        $cadeia = [];
        $extras = $lido['extracerts'] ?? [];
        foreach (is_array($extras) ? $extras : [] as $extra) {
            if (is_string($extra)) {
                $cadeia[] = $extra;
            }
        }

        return self::montar($certificado, $chave, $cadeia);
    }

    public static function dePem(string $certificadoPem, #[\SensitiveParameter] string $chavePem, #[\SensitiveParameter] ?string $senhaDaChave = null): self
    {
        $chave = openssl_pkey_get_private($chavePem, $senhaDaChave ?? '');
        if ($chave === false) {
            throw new CertificadoInvalido('Não foi possível ler a chave privada (formato inválido ou senha errada).');
        }

        $aberta = '';
        if (! openssl_pkey_export($chave, $aberta) || ! is_string($aberta)) {
            throw new CertificadoInvalido('Não foi possível ler a chave privada.');
        }

        return self::montar($certificadoPem, $aberta, []);
    }

    public function titular(): ?Inscricao
    {
        return $this->titular;
    }

    /** Nome comum (CN) do certificado, geralmente `RAZAO SOCIAL:DOCUMENTO`. */
    public function nome(): string
    {
        return $this->nome;
    }

    public function validoDe(): DateTimeImmutable
    {
        return $this->validoDe;
    }

    public function validoAte(): DateTimeImmutable
    {
        return $this->validoAte;
    }

    public function expirado(?DateTimeImmutable $agora = null): bool
    {
        return ($agora ?? new DateTimeImmutable())->getTimestamp() > $this->validoAte->getTimestamp();
    }

    public function aindaNaoValido(?DateTimeImmutable $agora = null): bool
    {
        return ($agora ?? new DateTimeImmutable())->getTimestamp() < $this->validoDe->getTimestamp();
    }

    /** Dias inteiros até o vencimento; negativo se já venceu. */
    public function venceEmDias(?DateTimeImmutable $agora = null): int
    {
        $segundos = $this->validoAte->getTimestamp() - ($agora ?? new DateTimeImmutable())->getTimestamp();

        return (int) floor($segundos / 86400);
    }

    public function permiteAutenticacaoDeCliente(): bool
    {
        return $this->autenticacaoDeCliente;
    }

    /**
     * Falha antes de qualquer requisição se o certificado não puder ser usado.
     */
    public function validarParaUso(?DateTimeImmutable $agora = null): void
    {
        if ($this->aindaNaoValido($agora)) {
            throw new CertificadoInvalido('O certificado ainda não é válido (início em ' . $this->validoDe->format('d/m/Y') . ').');
        }
        if ($this->expirado($agora)) {
            throw new CertificadoInvalido('O certificado expirou em ' . $this->validoAte->format('d/m/Y') . '.');
        }
        if (! $this->autenticacaoDeCliente) {
            throw new CertificadoInvalido('O certificado não tem o uso "Autenticação do Cliente", exigido pelo mTLS do governo.');
        }
    }

    /** O titular precisa ser informado; usado pelo emissor para o prestador. */
    public function exigirTitular(): Inscricao
    {
        return $this->titular
            ?? throw new ErroDeValidacao('Não foi possível extrair CNPJ ou CPF do certificado.');
    }

    /** @internal usado pelos adaptadores de transporte e assinatura */
    public function certificadoPem(): string
    {
        return $this->certificadoPem;
    }

    /** @internal usado pelos adaptadores de transporte e assinatura */
    public function chavePrivadaPem(): string
    {
        return ($this->chavePem)();
    }

    /**
     * @internal certificados intermediários, quando o PFX os traz (A-02)
     *
     * @return list<string>
     */
    public function cadeiaPem(): array
    {
        return $this->cadeiaPem;
    }

    /**
     * @return array<string, mixed>
     */
    public function jsonSerialize(): array
    {
        return $this->resumo();
    }

    /**
     * @return array<string, mixed>
     */
    public function __debugInfo(): array
    {
        return $this->resumo();
    }

    public function __toString(): string
    {
        return 'Certificado(' . $this->nome . ', válido até ' . $this->validoAte->format('Y-m-d') . ')';
    }

    public function __serialize(): array
    {
        throw new LogicException('Certificado não é serializável (contém chave privada).');
    }

    /**
     * @param  array<array-key, mixed>  $dados
     */
    public function __unserialize(array $dados): void
    {
        throw new LogicException('Certificado não é serializável (contém chave privada).');
    }

    /**
     * @return array<string, mixed>
     */
    private function resumo(): array
    {
        return [
            'nome' => $this->nome,
            'titular' => $this->titular === null ? null : (string) $this->titular,
            'valido_de' => $this->validoDe->format('Y-m-d'),
            'valido_ate' => $this->validoAte->format('Y-m-d'),
            'autenticacao_de_cliente' => $this->autenticacaoDeCliente,
        ];
    }

    /**
     * @param  list<string>  $cadeia
     */
    private static function montar(string $certificadoPem, #[\SensitiveParameter] string $chavePem, array $cadeia): self
    {
        $dados = openssl_x509_parse($certificadoPem);
        if ($dados === false) {
            throw new CertificadoInvalido('O conteúdo não é um certificado X.509 válido.');
        }

        $privada = openssl_pkey_get_private($chavePem);
        if ($privada === false || ! openssl_x509_check_private_key($certificadoPem, $privada)) {
            throw new CertificadoInvalido('A chave privada não corresponde ao certificado.');
        }

        $inicio = $dados['validFrom_time_t'] ?? null;
        $fim = $dados['validTo_time_t'] ?? null;
        if (! is_int($inicio) || ! is_int($fim)) {
            throw new CertificadoInvalido('O certificado não informa o período de validade.');
        }

        $fuso = new DateTimeZone('UTC');
        $validoDe = (new DateTimeImmutable('@' . $inicio))->setTimezone($fuso);
        $validoAte = (new DateTimeImmutable('@' . $fim))->setTimezone($fuso);

        $assunto = $dados['subject'] ?? [];
        $nome = is_array($assunto) ? ($assunto['CN'] ?? '') : '';
        $nome = is_string($nome) ? $nome : '';

        $extensoes = $dados['extensions'] ?? [];
        $eku = is_array($extensoes) && isset($extensoes['extendedKeyUsage']) && is_string($extensoes['extendedKeyUsage'])
            ? $extensoes['extendedKeyUsage']
            : null;
        // Sem extensão de uso estendido, qualquer uso é permitido.
        $cliente = $eku === null || str_contains($eku, 'Client Authentication');

        $der = self::derDoPem($certificadoPem);

        return new self(
            $certificadoPem,
            static fn(): string => $chavePem,
            $cadeia,
            TitularIcpBrasil::extrair($der, $nome),
            $nome,
            $validoDe,
            $validoAte,
            $cliente,
        );
    }

    private static function derDoPem(string $pem): string
    {
        $base64 = (string) preg_replace('/-----[^-]+-----|\s/', '', $pem);
        $der = base64_decode($base64, true);

        return $der === false ? '' : $der;
    }

    private static function explicarFalhaDoPfx(): string
    {
        $erros = [];
        while (($e = openssl_error_string()) !== false) {
            $erros[] = strtolower($e);
        }
        $texto = implode(' | ', $erros);

        if (str_contains($texto, 'mac verify') || str_contains($texto, 'bad decrypt') || str_contains($texto, 'wrong password')) {
            return 'Não foi possível abrir o certificado: senha incorreta ou arquivo corrompido.';
        }
        if (str_contains($texto, 'unsupported') || str_contains($texto, 'rc2') || str_contains($texto, 'legacy')) {
            return 'O PFX usa criptografia legada (RC2-40) que o OpenSSL 3 não lê. '
                . 'Reexporte o certificado com AES: openssl pkcs12 -legacy -in antigo.pfx -nodes -out tudo.pem && '
                . 'openssl pkcs12 -export -in tudo.pem -out novo.pfx.';
        }

        return 'Não foi possível abrir o certificado: formato inválido ou senha incorreta.';
    }
}
