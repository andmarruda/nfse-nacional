<?php

declare(strict_types=1);

namespace Andmarruda\NfseNacional\Infra\Http;

use Andmarruda\NfseNacional\Dominio\Certificado\Certificado;
use Andmarruda\NfseNacional\Dominio\Contratos\Transporte;
use Andmarruda\NfseNacional\Dominio\Erros\ErroDeConfiguracao;
use Andmarruda\NfseNacional\Dominio\Erros\FalhaDeTransporte;
use Andmarruda\NfseNacional\Dominio\Erros\LimiteDeRequisicoes;
use Andmarruda\NfseNacional\Dominio\Transporte\Requisicao;
use Andmarruda\NfseNacional\Dominio\Transporte\Resposta;
use GuzzleHttp\Client;
use GuzzleHttp\Exception\ConnectException;
use GuzzleHttp\Exception\GuzzleException;
use GuzzleHttp\Exception\RequestException;
use GuzzleHttp\HandlerStack;
use Psr\Http\Message\ResponseInterface;

/**
 * Transporte padrão: Guzzle com mTLS do emitente (SPEC-03).
 *
 * - HTTP/1.1 forçado (A-01).
 * - Verificação do servidor sempre ligada; só se escolhe o bundle de CA (A-03). Não há opção para desligar.
 * - Cadeia do certificado enviada junto, quando existir (A-02).
 * - PEM do cliente em arquivos temporários 0600, apagados em `finally`.
 */
final class TransporteGuzzle implements Transporte
{
    private const TAMANHO_DO_CORPO_NO_CONTEXTO = 500;

    /**
     * @param  string|null  $caBundle  caminho de um bundle próprio; `null` usa o do sistema
     * @param  HandlerStack|callable|null  $handler  só para testes (`MockHandler`)
     */
    public function __construct(
        private readonly int $timeout = 30,
        private readonly int $timeoutDeConexao = 10,
        private readonly ?string $caBundle = null,
        private readonly mixed $handler = null,
    ) {
        if ($caBundle !== null && ! is_file($caBundle)) {
            throw new ErroDeConfiguracao('nfse.http.ca_bundle aponta para um arquivo que não existe.');
        }
    }

    public function enviar(Requisicao $requisicao, Certificado $certificado): Resposta
    {
        $certificado->validarParaUso();

        $arquivos = [];

        try {
            $arquivoDoCertificado = $this->gravarTemporario(implode("\n", [$certificado->certificadoPem(), ...$certificado->cadeiaPem()]), $arquivos);
            $arquivoDaChave = $this->gravarTemporario($certificado->chavePrivadaPem(), $arquivos);

            $opcoes = [
                'cert' => $arquivoDoCertificado,
                'ssl_key' => $arquivoDaChave,
                'verify' => $this->caBundle ?? true,
                'version' => '1.1',
                'timeout' => $this->timeout,
                'connect_timeout' => $this->timeoutDeConexao,
                'http_errors' => false,
                'allow_redirects' => false,
                'headers' => ['Accept' => 'application/json'] + $requisicao->cabecalhos,
            ];

            if ($requisicao->corpo !== null) {
                $opcoes['body'] = $requisicao->corpo;
                $opcoes['headers'] += ['Content-Type' => 'application/json'];
            }

            try {
                $resposta = $this->cliente()->request($requisicao->metodo->value, $requisicao->url, $opcoes);
            } catch (ConnectException|RequestException $erro) {
                throw $this->falhaDeRede($erro, $requisicao, $arquivos);
            } catch (GuzzleException $erro) {
                throw new FalhaDeTransporte($this->limpar($erro->getMessage(), $arquivos), false, null, $this->contexto($requisicao), $requisicao->correlacao ?: null, $erro);
            }

            return $this->traduzir($resposta, $requisicao);
        } finally {
            foreach ($arquivos as $arquivo) {
                if (is_file($arquivo)) {
                    @unlink($arquivo);
                }
            }
        }
    }

    private function cliente(): Client
    {
        return $this->handler === null ? new Client() : new Client(['handler' => $this->handler]);
    }

    private function traduzir(ResponseInterface $resposta, Requisicao $requisicao): Resposta
    {
        $cabecalhos = [];
        foreach ($resposta->getHeaders() as $nome => $valores) {
            $cabecalhos[strtolower((string) $nome)] = implode(', ', $valores);
        }

        $status = $resposta->getStatusCode();
        $corpo = (string) $resposta->getBody();
        $contexto = $this->contexto($requisicao) + ['status' => $status, 'corpo' => $this->truncar($corpo)];
        $correlacao = $requisicao->correlacao ?: null;

        if ($status === 429) {
            $espera = $cabecalhos['retry-after'] ?? null;

            throw new LimiteDeRequisicoes(
                'O governo limitou a taxa de requisições (HTTP 429). Aguarde antes de tentar de novo.',
                $espera !== null && ctype_digit($espera) ? (int) $espera : null,
                $contexto,
                $correlacao,
            );
        }

        if ($status >= 500) {
            $repetivel = $requisicao->seguroRepetir() && in_array($status, [502, 503, 504], true);

            throw new FalhaDeTransporte("O servidor respondeu HTTP {$status}.", $repetivel, $status, $contexto, $correlacao);
        }

        return new Resposta($status, $cabecalhos, $corpo);
    }

    /**
     * @param  list<string>  $arquivos
     */
    private function falhaDeRede(ConnectException|RequestException $erro, Requisicao $requisicao, array $arquivos): FalhaDeTransporte
    {
        $mensagem = $this->limpar($erro->getMessage(), $arquivos);
        $tempoEsgotado = str_contains(strtolower($mensagem), 'timed out') || str_contains($mensagem, 'cURL error 28');
        $texto = $tempoEsgotado ? 'Tempo esgotado ao falar com o servidor.' : 'Falha de rede ao falar com o servidor.';

        // Em POST o servidor pode ter processado: quem decide é a reconciliação, nunca repetição às cegas.
        return new FalhaDeTransporte(
            $texto . ' ' . $mensagem,
            $requisicao->seguroRepetir(),
            null,
            $this->contexto($requisicao),
            $requisicao->correlacao ?: null,
            $erro,
        );
    }

    /**
     * @param  list<string>  $arquivos
     */
    private function gravarTemporario(string $conteudo, array &$arquivos): string
    {
        $caminho = tempnam(sys_get_temp_dir(), 'nfse-');
        if ($caminho === false) {
            throw new ErroDeConfiguracao('Não foi possível criar arquivo temporário para o certificado.');
        }

        $arquivos[] = $caminho;
        chmod($caminho, 0600);
        file_put_contents($caminho, $conteudo);

        return $caminho;
    }

    /**
     * @param  list<string>  $arquivos
     */
    private function limpar(string $mensagem, array $arquivos): string
    {
        return str_replace($arquivos, '[certificado]', $mensagem);
    }

    private function truncar(string $corpo): string
    {
        $limpo = (string) preg_replace('/[^\P{C}\n\t]+/u', '', $corpo);

        return mb_substr($limpo, 0, self::TAMANHO_DO_CORPO_NO_CONTEXTO);
    }

    /**
     * @return array<string, scalar|null>
     */
    private function contexto(Requisicao $requisicao): array
    {
        return ['metodo' => $requisicao->metodo->value, 'host' => $requisicao->host()];
    }
}
