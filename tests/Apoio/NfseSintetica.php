<?php

declare(strict_types=1);

namespace Andmarruda\NfseNacional\Tests\Apoio;

use Andmarruda\NfseNacional\Dominio\Contratos\Leiaute;
use Andmarruda\NfseNacional\Dominio\Leiaute\ArvoreDeCampos;

/**
 * Monta NFS-e sintéticas (nada aqui veio da Sefin) a partir de uma DPS: valores "calculados"
 * inventados, chave com dígito verificador inventado e assinatura de mentira, só para
 * exercitar leitura e validação contra o XSD. Determinístico: o mesmo insumo gera o mesmo XML.
 */
final class NfseSintetica
{
    private const ASSINATURA = '<Signature xmlns="http://www.w3.org/2000/09/xmldsig#"><SignedInfo>'
        . '<CanonicalizationMethod Algorithm="http://www.w3.org/TR/2001/REC-xml-c14n-20010315"/>'
        . '<SignatureMethod Algorithm="http://www.w3.org/2000/09/xmldsig#rsa-sha1"/>'
        . '<Reference URI="#%s"><Transforms>'
        . '<Transform Algorithm="http://www.w3.org/2000/09/xmldsig#enveloped-signature"/>'
        . '<Transform Algorithm="http://www.w3.org/TR/2001/REC-xml-c14n-20010315"/></Transforms>'
        . '<DigestMethod Algorithm="http://www.w3.org/2000/09/xmldsig#sha1"/>'
        . '<DigestValue>AAAAAAAAAAAAAAAAAAAAAAAAAAA=</DigestValue></Reference></SignedInfo>'
        . '<SignatureValue>QVNTSU5BVFVSQSBTSU5URVRJQ0E=</SignatureValue>'
        . '<KeyInfo><X509Data><X509Certificate>Q0VSVElGSUNBRE8gU0lOVEVUSUNP</X509Certificate></X509Data></KeyInfo>'
        . '</Signature>';

    /**
     * @param  ArvoreDeCampos  $dps  árvore pronta para o leiaute ({@see \Andmarruda\NfseNacional\Dps::paraArvore()})
     * @param  string  $formacaoDaChave  `1.01` (…+série9+DV) ou `1.02` (…+série5+aleatório4+DV)
     */
    public static function xml(ArvoreDeCampos $dps, Leiaute $leiaute, string $formacaoDaChave = '1.02'): string
    {
        $idDps = (string) $dps->obterTexto('infDPS.@Id');
        $cMun = (string) $dps->obterTexto('infDPS.cLocEmi');
        $competencia = substr((string) $dps->obterTexto('infDPS.dhEmi'), 2, 2) . substr((string) $dps->obterTexto('infDPS.dhEmi'), 5, 2);
        $inscricao = substr($idDps, 11, 14);
        $tipo = substr($idDps, 10, 1);
        $sufixo = $formacaoDaChave === '1.02'
            ? substr($idDps, 25, 5) . 'A1B2' . '0'
            : '123456789' . '0';
        $chave = $cMun . '2' . $tipo . $inscricao . '0000000000001' . $competencia . $sufixo;
        $id = 'NFS' . $chave;

        $valorDoServico = $dps->obterTexto('infDPS.valores.vServPrest.vServ') ?? '0.00';
        $aliquota = '2.00';
        $impostoEmCentavos = intdiv((int) str_replace('.', '', $valorDoServico) * 2, 100);
        $imposto = sprintf('%d.%02d', intdiv($impostoEmCentavos, 100), $impostoEmCentavos % 100);

        $nfse = ArvoreDeCampos::de([
            '@versao' => $leiaute->versao(),
            'infNFSe.@Id' => $id,
            'infNFSe.xLocEmi' => 'MUNICIPIO DE TESTE',
            'infNFSe.xLocPrestacao' => 'MUNICIPIO DE TESTE',
            'infNFSe.nNFSe' => '1',
            'infNFSe.cLocIncid' => $cMun,
            'infNFSe.xLocIncid' => 'MUNICIPIO DE TESTE',
            'infNFSe.xTribNac' => 'Serviço de teste (descrição sintética)',
            'infNFSe.verAplic' => 'sintetica/1.0',
            'infNFSe.ambGer' => '2',
            'infNFSe.tpEmis' => '1',
            'infNFSe.cStat' => '100',
            'infNFSe.dhProc' => '2026-12-01T10:00:05-03:00',
            'infNFSe.nDFSe' => '1',
            'infNFSe.emit.' . (strlen($inscricao) === 14 ? 'CNPJ' : 'CPF') => $inscricao,
            'infNFSe.emit.xNome' => 'PRESTADOR DE TESTE LTDA',
            'infNFSe.emit.enderNac.xLgr' => 'RUA DE TESTE',
            'infNFSe.emit.enderNac.nro' => '100',
            'infNFSe.emit.enderNac.xBairro' => 'CENTRO',
            'infNFSe.emit.enderNac.cMun' => $cMun,
            'infNFSe.emit.enderNac.UF' => 'SP',
            'infNFSe.emit.enderNac.CEP' => '01310100',
            'infNFSe.valores.vBC' => $valorDoServico,
            'infNFSe.valores.pAliqAplic' => $aliquota,
            'infNFSe.valores.vISSQN' => $imposto,
            'infNFSe.valores.vLiq' => $valorDoServico,
        ])->mesclar($dps->comPrefixo('infNFSe.DPS'));

        $xml = $leiaute->serializar('NFSe', $nfse);

        return str_replace('</infNFSe>', '</infNFSe>' . sprintf(self::ASSINATURA, $id), $xml);
    }
}
