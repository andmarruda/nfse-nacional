<?php

declare(strict_types=1);

namespace Andmarruda\NfseNacional\Infra\Sefin;

use Andmarruda\NfseNacional\Aplicacao\ResolvedorDeEndpoint;
use Andmarruda\NfseNacional\Dominio\Contratos\Sefin;
use Andmarruda\NfseNacional\Dominio\Contratos\Transporte;
use Andmarruda\NfseNacional\Dominio\Enums\Ambiente;
use Andmarruda\NfseNacional\Dominio\Erros\AcessoNegado;
use Andmarruda\NfseNacional\Dominio\Erros\Apontamento;
use Andmarruda\NfseNacional\Dominio\Erros\ErroDeValidacao;
use Andmarruda\NfseNacional\Dominio\Erros\FalhaDeTransporte;
use Andmarruda\NfseNacional\Dominio\Erros\LimiteDeRequisicoes;
use Andmarruda\NfseNacional\Dominio\Erros\NaoEncontrado;
use Andmarruda\NfseNacional\Dominio\Erros\RejeicaoFiscal;
use Andmarruda\NfseNacional\Dominio\Erros\RequisicaoInvalida;
use Andmarruda\NfseNacional\Dominio\Erros\RespostaInesperada;
use Andmarruda\NfseNacional\Dominio\Operacoes\Operacao;
use Andmarruda\NfseNacional\Dominio\Sefin\RespostaDeEmissao;
use Andmarruda\NfseNacional\Dominio\Sefin\ResultadoConsultaDps;
use Andmarruda\NfseNacional\Dominio\Transporte\ContextoDeChamada;
use Andmarruda\NfseNacional\Dominio\Transporte\Requisicao;
use Andmarruda\NfseNacional\Dominio\Transporte\Resposta;
use Andmarruda\NfseNacional\Dominio\Valores\ChaveAcesso;
use Andmarruda\NfseNacional\Dominio\Valores\IdDps;
use Andmarruda\NfseNacional\Infra\Http\CorpoDeErro;
use Andmarruda\NfseNacional\Infra\Xml\Codec;
use DateTimeImmutable;
use Throwable;

/**
 * Sefin Nacional, operações do contribuinte (SPEC-06). Traduz status HTTP em tipos do domínio;
 * não repete nada sozinho (repetição é dos decoradores de transporte e, no POST, nunca automática).
 */
final readonly class ClienteSefin implements Sefin
{
    /**
     * Qual método atende cada operação ativa (FF-01 liga o catálogo ao código).
     *
     * @var array<string, string>
     */
    public const OPERACOES = [
        'sefin.emitir' => 'emitir',
        'sefin.consultar_nfse' => 'consultarNfse',
        'sefin.consultar_dps' => 'consultarDps',
        'sefin.verificar_dps' => 'existeDps',
        'sefin.emitir_por_decisao_judicial' => 'emitirPorDecisaoJudicial',
    ];

    public function __construct(
        private Transporte $transporte,
        private ResolvedorDeEndpoint $endpoints,
        private Codec $codec = new Codec(),
    ) {}

    public function emitir(ContextoDeChamada $contexto, string $dpsAssinada): RespostaDeEmissao
    {
        $resposta = $this->enviar($contexto, Operacao::SefinEmitir, [], $this->corpo('dpsXmlGZipB64', $dpsAssinada));

        return $this->respostaDeEmissao(Operacao::SefinEmitir, $resposta);
    }

    public function emitirPorDecisaoJudicial(ContextoDeChamada $contexto, string $nfseAssinada): RespostaDeEmissao
    {
        $resposta = $this->enviar($contexto, Operacao::SefinEmitirPorDecisaoJudicial, [], $this->corpo('xmlGZipB64', $nfseAssinada));

        return $this->respostaDeEmissao(Operacao::SefinEmitirPorDecisaoJudicial, $resposta);
    }

    public function consultarNfse(ContextoDeChamada $contexto, ChaveAcesso $chave): string
    {
        $operacao = Operacao::SefinConsultarNfse;
        $resposta = $this->enviar($contexto, $operacao, ['chaveAcesso' => $chave->valor()]);

        if ($resposta->sucesso()) {
            $dados = $this->objeto($operacao, $resposta);
            $xml = $this->textoObrigatorio($operacao, $dados, 'nfseXmlGZipB64', $resposta);

            return $this->descompactar($operacao, $xml);
        }

        if ($resposta->status === 404) {
            throw new NaoEncontrado('NFS-e não encontrada para a chave informada.', ['operacao' => $operacao->value, 'status' => 404]);
        }

        throw $this->erroDeConsulta($operacao, $resposta);
    }

    public function consultarDps(ContextoDeChamada $contexto, IdDps $id): ResultadoConsultaDps
    {
        $operacao = Operacao::SefinConsultarDps;
        $resposta = $this->enviar($contexto, $operacao, ['id' => $id->valor()]);

        if ($resposta->sucesso()) {
            $chave = $resposta->json()['chaveAcesso'] ?? null;

            // A-34: quem não é parte da nota recebe 200 sem chave. "Gerada" não depende da chave.
            return new ResultadoConsultaDps(true, is_string($chave) && $chave !== '' ? $this->chave($operacao, $chave) : null);
        }

        if ($resposta->status === 404) {
            return new ResultadoConsultaDps(false);
        }

        throw $this->erroDeConsulta($operacao, $resposta);
    }

    public function existeDps(ContextoDeChamada $contexto, IdDps $id): bool
    {
        $operacao = Operacao::SefinVerificarDps;
        $resposta = $this->enviar($contexto, $operacao, ['id' => $id->valor()]);

        if ($resposta->sucesso()) {
            return true;
        }

        if ($resposta->status === 404) {
            return false;
        }

        throw $this->erroDeConsulta($operacao, $resposta);
    }

    /**
     * @param  array<string, scalar>  $parametros
     */
    private function enviar(ContextoDeChamada $contexto, Operacao $operacao, array $parametros, ?string $corpo = null): Resposta
    {
        $url = $this->endpoints->url(
            $operacao,
            $contexto->ambiente,
            $contexto->geracao,
            $parametros,
            emitente: $contexto->emitente->nome,
        );

        $requisicao = new Requisicao(
            metodo: $operacao->metodo(),
            url: $url,
            cabecalhos: $corpo === null ? [] : ['Content-Type' => 'application/json'],
            corpo: $corpo,
            operacao: $operacao,
            correlacao: bin2hex(random_bytes(8)),
        );

        return $this->transporte->enviar($requisicao, $contexto->emitente->certificado);
    }

    private function corpo(string $campo, string $xml): string
    {
        if (trim($xml) === '') {
            throw new ErroDeValidacao('Não há XML para enviar.');
        }

        return json_encode([$campo => $this->codec->compactar($xml)], JSON_THROW_ON_ERROR);
    }

    private function respostaDeEmissao(Operacao $operacao, Resposta $resposta): RespostaDeEmissao
    {
        if (! $resposta->sucesso()) {
            throw $this->erroDeEmissao($operacao, $resposta);
        }

        $dados = $this->objeto($operacao, $resposta);

        return new RespostaDeEmissao(
            idDps: $this->idDps($operacao, $this->textoObrigatorio($operacao, $dados, 'idDps', $resposta)),
            chave: $this->chave($operacao, $this->textoObrigatorio($operacao, $dados, 'chaveAcesso', $resposta)),
            xmlNfse: $this->descompactar($operacao, $this->textoObrigatorio($operacao, $dados, 'nfseXmlGZipB64', $resposta)),
            alertas: $this->alertas($dados['alertas'] ?? null),
            ambiente: $this->ambiente($operacao, $dados['tipoAmbiente'] ?? null),
            versaoDoAplicativo: is_string($dados['versaoAplicativo'] ?? null) ? $dados['versaoAplicativo'] : '',
            processadoEm: $this->data($operacao, $dados['dataHoraProcessamento'] ?? null),
        );
    }

    private function erroDeEmissao(Operacao $operacao, Resposta $resposta): Throwable
    {
        $contexto = ['operacao' => $operacao->value, 'status' => $resposta->status];

        return match (true) {
            $resposta->status === 400 => $this->rejeicao($operacao, $resposta),
            default => $this->erroComum($operacao, $resposta, $contexto),
        };
    }

    private function erroDeConsulta(Operacao $operacao, Resposta $resposta): Throwable
    {
        $contexto = ['operacao' => $operacao->value, 'status' => $resposta->status];

        if ($resposta->status === 400) {
            $apontamentos = CorpoDeErro::apontamentos($resposta);

            return new RequisicaoInvalida($apontamentos, $apontamentos === [] ? 'Requisição recusada (400): ' . CorpoDeErro::trecho($resposta) : '', $contexto);
        }

        if ($resposta->status === 404) {
            return new NaoEncontrado('Recurso não encontrado.', $contexto);
        }

        return $this->erroComum($operacao, $resposta, $contexto);
    }

    /**
     * @param  array<string, scalar|null>  $contexto
     */
    private function erroComum(Operacao $operacao, Resposta $resposta, array $contexto): Throwable
    {
        $apontamentos = CorpoDeErro::apontamentos($resposta);
        $detalhe = $apontamentos === []
            ? CorpoDeErro::trecho($resposta)
            : implode('; ', array_map(static fn(Apontamento $a): string => (string) $a, $apontamentos));

        return match (true) {
            $resposta->status === 401 || $resposta->status === 403 => new AcessoNegado(
                "Acesso negado pela Sefin ({$resposta->status}) em {$operacao->value}: certificado fora do padrão ou sem permissão sobre o recurso. {$detalhe}",
                $contexto,
            ),
            $resposta->status === 429 => new LimiteDeRequisicoes(
                'Limite de requisições da Sefin atingido.',
                is_numeric($resposta->cabecalho('retry-after')) ? (int) $resposta->cabecalho('retry-after') : null,
                $contexto,
            ),
            $resposta->status >= 500 => new FalhaDeTransporte(
                "A Sefin respondeu {$resposta->status} em {$operacao->value}: {$detalhe}",
                $operacao->seguroRepetir(),
                $resposta->status,
                $contexto,
            ),
            default => new RespostaInesperada(
                "Status {$resposta->status} não previsto em {$operacao->value}: {$detalhe}",
                $contexto,
            ),
        };
    }

    private function rejeicao(Operacao $operacao, Resposta $resposta): Throwable
    {
        $apontamentos = CorpoDeErro::apontamentos($resposta);
        $contexto = ['operacao' => $operacao->value, 'status' => $resposta->status];

        if ($apontamentos === []) {
            return new RespostaInesperada('A Sefin recusou o documento (400) sem apontamentos legíveis: ' . CorpoDeErro::trecho($resposta), $contexto);
        }

        return new RejeicaoFiscal($apontamentos, CorpoDeErro::idDps($resposta), $contexto);
    }

    /**
     * @return array<array-key, mixed>
     */
    private function objeto(Operacao $operacao, Resposta $resposta): array
    {
        return $resposta->json() ?? throw new RespostaInesperada(
            "A Sefin respondeu {$resposta->status} em {$operacao->value} com corpo que não é JSON: " . CorpoDeErro::trecho($resposta),
            ['operacao' => $operacao->value, 'status' => $resposta->status],
        );
    }

    /**
     * @param  array<array-key, mixed>  $dados
     */
    private function textoObrigatorio(Operacao $operacao, array $dados, string $campo, Resposta $resposta): string
    {
        $valor = $dados[$campo] ?? null;

        return is_string($valor) && $valor !== '' ? $valor : throw new RespostaInesperada(
            "Resposta de {$operacao->value} sem o campo {$campo}.",
            ['operacao' => $operacao->value, 'status' => $resposta->status],
        );
    }

    private function descompactar(Operacao $operacao, string $base64): string
    {
        try {
            return $this->codec->descompactar($base64);
        } catch (RespostaInesperada $e) {
            throw new RespostaInesperada("XML de {$operacao->value} ilegível: {$e->getMessage()}", ['operacao' => $operacao->value], previous: $e);
        }
    }

    private function idDps(Operacao $operacao, string $texto): IdDps
    {
        try {
            return IdDps::de($texto);
        } catch (ErroDeValidacao $e) {
            throw new RespostaInesperada("Id de DPS inválido na resposta de {$operacao->value}: {$e->getMessage()}", ['operacao' => $operacao->value], previous: $e);
        }
    }

    private function chave(Operacao $operacao, string $texto): ChaveAcesso
    {
        try {
            return ChaveAcesso::de($texto);
        } catch (ErroDeValidacao $e) {
            throw new RespostaInesperada("Chave de acesso inválida na resposta de {$operacao->value}: {$e->getMessage()}", ['operacao' => $operacao->value], previous: $e);
        }
    }

    private function ambiente(Operacao $operacao, mixed $tipo): Ambiente
    {
        return match ($tipo) {
            1 => Ambiente::Producao,
            2 => Ambiente::ProducaoRestrita,
            default => throw new RespostaInesperada("tipoAmbiente inesperado na resposta de {$operacao->value}.", ['operacao' => $operacao->value]),
        };
    }

    private function data(Operacao $operacao, mixed $texto): DateTimeImmutable
    {
        try {
            return new DateTimeImmutable(is_string($texto) ? $texto : '');
        } catch (Throwable $e) {
            throw new RespostaInesperada("dataHoraProcessamento inválida na resposta de {$operacao->value}.", ['operacao' => $operacao->value], previous: $e);
        }
    }

    /**
     * @return list<Apontamento>
     */
    private function alertas(mixed $alertas): array
    {
        if (! is_array($alertas)) {
            return [];
        }

        return CorpoDeErro::apontamentos(new Resposta(200, corpo: json_encode(['erros' => array_values($alertas)], JSON_THROW_ON_ERROR)));
    }
}
