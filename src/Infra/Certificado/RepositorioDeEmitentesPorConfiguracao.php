<?php

declare(strict_types=1);

namespace Andmarruda\NfseNacional\Infra\Certificado;

use Andmarruda\NfseNacional\Dominio\Certificado\Certificado;
use Andmarruda\NfseNacional\Dominio\Contratos\RepositorioDeEmitentes;
use Andmarruda\NfseNacional\Dominio\Emitentes\Emitente;
use Andmarruda\NfseNacional\Dominio\Erros\CertificadoInvalido;
use Andmarruda\NfseNacional\Dominio\Erros\ErroDeConfiguracao;
use Andmarruda\NfseNacional\Dominio\Valores\CodigoMunicipio;

/**
 * Driver `config`: lê `nfse.emitentes` (SPEC-02). `certificado` aceita caminho de arquivo PFX
 * ou `base64:<conteúdo>`; os emitentes são montados sob demanda e guardados em memória.
 */
final class RepositorioDeEmitentesPorConfiguracao implements RepositorioDeEmitentes
{
    /** @var array<string, Emitente> */
    private array $cache = [];

    /**
     * @param  array<array-key, mixed>  $configuracao  o trecho `nfse.emitentes`
     */
    public function __construct(private readonly array $configuracao) {}

    public function obter(string $nome): Emitente
    {
        if (isset($this->cache[$nome])) {
            return $this->cache[$nome];
        }

        $lista = $this->configuracao['lista'] ?? [];
        $definicao = is_array($lista) ? ($lista[$nome] ?? null) : null;
        if (! is_array($definicao)) {
            throw new ErroDeConfiguracao(
                "Emitente '{$nome}' não está configurado. Defina 'nfse.emitentes.lista.{$nome}'.",
                ['emitente' => $nome],
            );
        }

        $origem = $definicao['certificado'] ?? null;
        if (! is_string($origem) || $origem === '') {
            throw new ErroDeConfiguracao(
                "O emitente '{$nome}' não tem certificado. Defina 'nfse.emitentes.lista.{$nome}.certificado' (caminho do PFX ou base64:...).",
                ['emitente' => $nome],
            );
        }

        $senha = $definicao['senha'] ?? '';
        $certificado = Certificado::dePfx($this->bytesDo($origem, $nome), is_string($senha) ? $senha : '');

        $municipio = $definicao['municipio'] ?? null;
        $padroes = $definicao['padroes'] ?? [];

        return $this->cache[$nome] = new Emitente(
            $nome,
            $certificado,
            is_string($municipio) || is_int($municipio) ? ($municipio === '' ? null : CodigoMunicipio::de($municipio)) : null,
            $this->padroes($padroes),
        );
    }

    public function padrao(): Emitente
    {
        $padrao = $this->configuracao['padrao'] ?? null;
        if (! is_string($padrao) || $padrao === '') {
            throw new ErroDeConfiguracao("Defina 'nfse.emitentes.padrao' com o nome de um emitente.");
        }

        return $this->obter($padrao);
    }

    public function nomes(): array
    {
        $lista = $this->configuracao['lista'] ?? [];

        return is_array($lista) ? array_map('strval', array_keys($lista)) : [];
    }

    private function bytesDo(string $origem, string $nome): string
    {
        if (str_starts_with($origem, 'base64:')) {
            $bytes = base64_decode(substr($origem, 7), true);
            if ($bytes === false || $bytes === '') {
                throw new CertificadoInvalido("O certificado base64 do emitente '{$nome}' é inválido.", ['emitente' => $nome]);
            }

            return $bytes;
        }

        $bytes = is_file($origem) && is_readable($origem) ? file_get_contents($origem) : false;
        if ($bytes === false) {
            throw new CertificadoInvalido(
                "Arquivo de certificado do emitente '{$nome}' não encontrado ou ilegível: {$origem}",
                ['emitente' => $nome],
            );
        }

        return $bytes;
    }

    /**
     * @return array<string, scalar|null>
     */
    private function padroes(mixed $padroes): array
    {
        $saida = [];
        if (is_array($padroes)) {
            foreach ($padroes as $chave => $valor) {
                if (is_scalar($valor) || $valor === null) {
                    $saida[(string) $chave] = $valor;
                }
            }
        }

        return $saida;
    }
}
