<?php

declare(strict_types=1);

namespace Andmarruda\NfseNacional\Dominio\Leiaute;

use Andmarruda\NfseNacional\Dominio\Erros\ErroDeValidacao;
use DateTimeInterface;

/**
 * Validação local mínima da DPS (SPEC-05): só o que evita uma ida inútil ao servidor e é estável.
 * O resto das regras de negócio pertence à Sefin; o pacote traduz a rejeição (SPEC-12).
 * O XSD é validado à parte, na serialização (SPEC-04).
 *
 * Os caminhos são relativos a `infDPS`.
 */
final class ValidacaoLocalDaDps
{
    /**
     * @return list<string> problemas encontrados, em português
     */
    public static function problemas(ArvoreDeCampos $dps): array
    {
        return array_values(array_filter([
            ...self::prestadorEmitente($dps),
            ...self::competenciaAteEmissao($dps),
            ...self::totalDeTributos($dps),
            ...self::valoresNaoNegativos($dps),
            ...self::aliquotaDoMeEpp($dps),
        ]));
    }

    /**
     * @throws ErroDeValidacao
     */
    public static function exigirValida(ArvoreDeCampos $dps): void
    {
        $problemas = self::problemas($dps);
        if ($problemas === []) {
            return;
        }

        throw new ErroDeValidacao("A DPS tem problemas que a Sefin rejeitaria:\n- " . implode("\n- ", $problemas));
    }

    /**
     * A-14: prestador emitente (`tpEmit` = 1) não informa nome, endereço nem NIF.
     *
     * @return list<string>
     */
    private static function prestadorEmitente(ArvoreDeCampos $dps): array
    {
        $tipo = $dps->obterTexto('tpEmit');
        if ($tipo !== null && $tipo !== '1') {
            return [];
        }

        $problemas = [];
        if ($dps->tem('prest.xNome')) {
            $problemas[] = 'Quando o prestador emite (tpEmit = 1), o nome do prestador não pode ser informado (E0121).';
        }
        if ($dps->dentroDe('prest.end')->estaVazia() === false) {
            $problemas[] = 'Quando o prestador emite (tpEmit = 1), o endereço do prestador não pode ser informado (E0128).';
        }
        if ($dps->tem('prest.NIF') || $dps->tem('prest.cNaoNIF')) {
            $problemas[] = 'Quando o prestador emite (tpEmit = 1), o NIF do prestador não pode ser informado (E0112).';
        }

        return $problemas;
    }

    /**
     * A-12: a competência não pode ser posterior à data de emissão.
     *
     * @return list<string>
     */
    private static function competenciaAteEmissao(ArvoreDeCampos $dps): array
    {
        $competencia = self::dia($dps->obter('dCompet'));
        $emissao = self::dia($dps->obter('dhEmi'));

        if ($competencia === null || $emissao === null || $competencia <= $emissao) {
            return [];
        }

        return ["A competência ({$competencia}) não pode ser posterior à data de emissão ({$emissao}) (E0015)."];
    }

    /**
     * Exatamente uma opção de total de tributos.
     *
     * @return list<string>
     */
    private static function totalDeTributos(ArvoreDeCampos $dps): array
    {
        if ($dps->dentroDe('valores.trib')->estaVazia()) {
            return [];
        }

        $opcoes = array_filter([
            'valores' => ! $dps->dentroDe('valores.trib.totTrib.vTotTrib')->estaVazia(),
            'percentuais' => ! $dps->dentroDe('valores.trib.totTrib.pTotTrib')->estaVazia(),
            'indicador (indTotTrib)' => $dps->tem('valores.trib.totTrib.indTotTrib'),
            'percentual do Simples (pTotTribSN)' => $dps->tem('valores.trib.totTrib.pTotTribSN'),
        ]);

        return match (count($opcoes)) {
            1 => [],
            0 => ['Informe uma opção de total de tributos: valores, percentuais, indicador (indTotTrib) ou percentual do Simples.'],
            default => ['Informe só uma opção de total de tributos; há mais de uma: ' . implode(', ', array_keys($opcoes)) . '.'],
        };
    }

    /**
     * Valores monetários e percentuais (`v…`, `p…`) não podem ser negativos, exceto o ajuste de
     * base do IBS/CBS no comércio exterior, que o XSD admite negativo.
     *
     * @return list<string>
     */
    private static function valoresNaoNegativos(ArvoreDeCampos $dps): array
    {
        $problemas = [];
        foreach ($dps->todos() as $caminho => $valor) {
            $nome = (string) preg_replace('/^.*\./', '', (string) $caminho);
            if (preg_match('/^[vp][A-Z]/', $nome) !== 1 || $nome === 'vAjusteBCIBSCBSComExt') {
                continue;
            }
            if (is_string($valor) && str_starts_with(trim($valor), '-')) {
                $problemas[] = "O valor de {$caminho} não pode ser negativo.";
            }
        }

        return $problemas;
    }

    /**
     * A-19: ME/EPP do Simples Nacional sem retenção do ISSQN não informa alíquota (E0625).
     *
     * @return list<string>
     */
    private static function aliquotaDoMeEpp(ArvoreDeCampos $dps): array
    {
        if ($dps->obterTexto('prest.regTrib.opSimpNac') === '3'
            && $dps->tem('valores.trib.tribMun.pAliq')
            && $dps->obterTexto('valores.trib.tribMun.tpRetISSQN') === '1') {
            return ['Prestador ME/EPP optante pelo Simples Nacional, sem retenção do ISSQN, não informa alíquota (E0625).'];
        }

        return [];
    }

    private static function dia(mixed $valor): ?string
    {
        if ($valor instanceof DateTimeInterface) {
            return $valor->format('Y-m-d');
        }

        if ((is_string($valor) || $valor instanceof \Stringable) && preg_match('/^(\d{4}-\d{2}-\d{2})/', (string) $valor, $m) === 1) {
            return $m[1];
        }

        return null;
    }
}
