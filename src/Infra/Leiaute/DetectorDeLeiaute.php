<?php

declare(strict_types=1);

namespace Andmarruda\NfseNacional\Infra\Leiaute;

use Andmarruda\NfseNacional\Dominio\Contratos\Leiaute;
use Andmarruda\NfseNacional\Dominio\Erros\ErroDeConfiguracao;
use Andmarruda\NfseNacional\Dominio\Erros\RespostaInesperada;
use Andmarruda\NfseNacional\Infra\Xml\LeitorXml;
use DOMElement;

/**
 * Escolhe o leiaute de um XML recebido pelo conteúdo: o atributo `versao` da raiz decide
 * (`NFSe`, `DPS`, `evento`…). A resposta da Sefin não diz em que leiaute veio; o documento diz.
 */
final class DetectorDeLeiaute
{
    /**
     * @param  array<string, callable(): Leiaute>  $fabricas  versão → fábrica
     */
    public function __construct(
        private readonly array $fabricas,
        private readonly LeitorXml $leitor = new LeitorXml(),
    ) {}

    public static function padrao(): self
    {
        return new self(LeiautesInstalados::fabricas());
    }

    /**
     * @throws RespostaInesperada quando o XML não traz versão
     * @throws ErroDeConfiguracao quando a versão não está instalada
     */
    public function para(string $xml): Leiaute
    {
        return ($this->fabricaDa($this->versaoDo($xml)))();
    }

    public function versaoDo(string $xml): string
    {
        $raiz = $this->leitor->carregar($xml)->documentElement;
        if (! $raiz instanceof DOMElement) {
            throw new RespostaInesperada('XML sem elemento raiz.');
        }

        $versao = $raiz->getAttribute('versao');
        if ($versao === '') {
            throw new RespostaInesperada("O elemento {$raiz->localName} não traz o atributo versao; não dá para saber o leiaute.");
        }

        return $versao;
    }

    /**
     * @return callable(): Leiaute
     */
    private function fabricaDa(string $versao): callable
    {
        return $this->fabricas[$versao] ?? throw new ErroDeConfiguracao(
            "O leiaute {$versao} não está instalado neste pacote (instalados: " . implode(', ', array_keys($this->fabricas)) . '). Atualize o pacote.',
        );
    }
}
