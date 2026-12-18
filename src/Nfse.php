<?php

declare(strict_types=1);

namespace Andmarruda\NfseNacional;

use Andmarruda\NfseNacional\Dominio\Contratos\Leiaute;
use Andmarruda\NfseNacional\Dominio\Erros\RespostaInesperada;
use Andmarruda\NfseNacional\Dominio\Leiaute\ArvoreDeCampos;
use Andmarruda\NfseNacional\Dominio\Valores\ChaveAcesso;
use Andmarruda\NfseNacional\Dominio\Valores\IdNfse;
use Andmarruda\NfseNacional\Infra\Leiaute\DetectorDeLeiaute;
use DateTimeImmutable;
use DateTimeInterface;
use Stringable;

/**
 * NFS-e autorizada, lida do XML devolvido pela Sefin Nacional. Imutável.
 *
 * `xml()` devolve o documento original byte a byte (é ele que vale como documento fiscal e que
 * guarda a assinatura da Sefin). Os demais acessores leem a árvore já interpretada pelo leiaute.
 * Caminhos de `obter()` são relativos a `infNFSe` (`emit.xNome`, `valores.vLiq`, `@Id`,
 * `DPS.infDPS.serv.cServ.cTribNac`).
 */
final readonly class Nfse
{
    /**
     * @param  list<string>  $alertas  avisos que acompanham a resposta da Sefin (não fazem parte do XML)
     */
    private function __construct(
        private string $xml,
        private ArvoreDeCampos $arvore,
        private string $versaoDoLeiaute,
        private array $alertas,
    ) {}

    /**
     * @param  list<string>  $alertas
     *
     * @throws RespostaInesperada quando o XML não é uma NFS-e
     */
    public static function deXml(string $xml, ?Leiaute $leiaute = null, array $alertas = []): self
    {
        $leiaute ??= DetectorDeLeiaute::padrao()->para($xml);

        return $leiaute->lerNfse($xml, $alertas);
    }

    /**
     * Usado pelos leiautes; prefira {@see self::deXml()}.
     *
     * @param  list<string>  $alertas
     *
     * @throws RespostaInesperada
     */
    public static function daArvore(string $xml, ArvoreDeCampos $arvoreDoDocumento, string $versaoDoLeiaute, array $alertas = []): self
    {
        $arvore = $arvoreDoDocumento->dentroDe('infNFSe');

        if (! $arvoreDoDocumento->tem('infNFSe.@Id') || ! $arvore->tem('DPS.infDPS.@Id')) {
            throw new RespostaInesperada('O XML não é uma NFS-e: faltam infNFSe/@Id ou a DPS interna.');
        }

        $nfse = new self($xml, $arvore, $versaoDoLeiaute, $alertas);
        $nfse->id(); // falha cedo com Id malformado

        return $nfse;
    }

    /** XML original, sem nenhuma alteração. */
    public function xml(): string
    {
        return $this->xml;
    }

    public function versaoDoLeiaute(): string
    {
        return $this->versaoDoLeiaute;
    }

    public function id(): IdNfse
    {
        return IdNfse::de($this->texto('@Id'));
    }

    public function chave(): ChaveAcesso
    {
        return $this->id()->chave();
    }

    /** Número da NFS-e (`nNFSe`), como texto. */
    public function numero(): string
    {
        return $this->texto('nNFSe');
    }

    /** A DPS que originou a nota, como {@see Dps}. */
    public function dps(): Dps
    {
        return Dps::deCampos($this->arvore->dentroDe('DPS.infDPS')->todos());
    }

    /** Emitente como a Sefin o gravou (`emit`). */
    public function emitente(): ArvoreDeCampos
    {
        return $this->arvore->dentroDe('emit');
    }

    /** Valores calculados pela Sefin (`valores`: base de cálculo, alíquota aplicada, ISSQN, líquido…). */
    public function valores(): ArvoreDeCampos
    {
        return $this->arvore->dentroDe('valores');
    }

    /** Código IBGE do município de incidência do ISSQN, quando a Sefin o informa. */
    public function localIncidencia(): ?string
    {
        return $this->arvore->obterTexto('cLocIncid');
    }

    /** Valor cru de `ambGer` (ambiente gerador da NFS-e), conforme o leiaute. */
    public function ambienteGerador(): string
    {
        return $this->texto('ambGer');
    }

    public function processadaEm(): DateTimeImmutable
    {
        return new DateTimeImmutable($this->texto('dhProc'));
    }

    /** Código de situação da NFS-e (`cStat`). */
    public function situacao(): string
    {
        return $this->texto('cStat');
    }

    /**
     * @return list<string>
     */
    public function alertas(): array
    {
        return $this->alertas;
    }

    /** Qualquer campo, por caminho relativo a `infNFSe`. */
    public function obter(string $caminho): string|int|Stringable|DateTimeInterface|null
    {
        return $this->arvore->obter($caminho);
    }

    public function obterTexto(string $caminho): ?string
    {
        return $this->arvore->obterTexto($caminho);
    }

    public function tem(string $caminho): bool
    {
        return $this->arvore->tem($caminho);
    }

    /** Árvore completa sob `infNFSe`. */
    public function arvore(): ArvoreDeCampos
    {
        return $this->arvore;
    }

    private function texto(string $caminho): string
    {
        return $this->arvore->obterTexto($caminho)
            ?? throw new RespostaInesperada("A NFS-e não traz o campo {$caminho}.");
    }
}
