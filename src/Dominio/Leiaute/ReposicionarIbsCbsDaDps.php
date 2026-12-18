<?php

declare(strict_types=1);

namespace Andmarruda\NfseNacional\Dominio\Leiaute;

use Andmarruda\NfseNacional\Dominio\Erros\CampoNaoSuportadoNoLeiaute;

/**
 * Ajuste 1.02 → 1.01 do IBS/CBS na DPS, só com o que a NT 009 v1.02 declara como reposicionamento:
 *
 * - itens 2.11 e 2.3 do `finNFSe`: `finNFSe`, `indDest` e `dest` saem da raiz de `infDPS` (1.02)
 *   e ficam dentro de `IBSCBS` (1.01);
 * - item 2.16: `CST` e `cClassTrib` ficam antes de `gIBSCBS` (1.02) ou dentro dele (1.01).
 *
 * No 1.01 esses três campos só existem dentro de `IBSCBS`. Sem o grupo `IBSCBS` na DPS, `finNFSe`
 * e `indDest` valem `0` nos dois leiautes (únicos valores dos XSD) e são omitidos; qualquer outra
 * coisa (valor diferente de `0`, ou `dest`) não tem onde ir e falha, em vez de ser descartada.
 */
final readonly class ReposicionarIbsCbsDaDps implements Ajuste
{
    /**
     * @param  string  $prefixo  onde está o conteúdo de `infDPS` na árvore (`infDPS`, ou `infNFSe.DPS.infDPS` na NFS-e)
     */
    public function __construct(private string $prefixo) {}

    public function aplicar(ArvoreDeCampos $arvore): ArvoreDeCampos
    {
        $base = $this->prefixo;

        if (! $this->temIbsCbs($arvore)) {
            return $this->omitirPadroes($arvore);
        }

        foreach (['finNFSe', 'indDest', 'dest'] as $campo) {
            $arvore = $arvore->mover("{$base}.{$campo}", "{$base}.IBSCBS.{$campo}");
        }

        foreach (['CST', 'cClassTrib'] as $campo) {
            $arvore = $arvore->mover("{$base}.IBSCBS.valores.trib.{$campo}", "{$base}.IBSCBS.valores.trib.gIBSCBS.{$campo}");
        }

        return $arvore;
    }

    public function reverter(ArvoreDeCampos $arvore): ArvoreDeCampos
    {
        $base = $this->prefixo;

        foreach (['finNFSe', 'indDest', 'dest'] as $campo) {
            $arvore = $arvore->mover("{$base}.IBSCBS.{$campo}", "{$base}.{$campo}");
        }

        foreach (['CST', 'cClassTrib'] as $campo) {
            $arvore = $arvore->mover("{$base}.IBSCBS.valores.trib.gIBSCBS.{$campo}", "{$base}.IBSCBS.valores.trib.{$campo}");
        }

        return $arvore;
    }

    private function temIbsCbs(ArvoreDeCampos $arvore): bool
    {
        $inicio = $this->prefixo . '.IBSCBS.';
        foreach ($arvore->caminhos() as $caminho) {
            if (str_starts_with($caminho, $inicio)) {
                return true;
            }
        }

        return false;
    }

    private function omitirPadroes(ArvoreDeCampos $arvore): ArvoreDeCampos
    {
        $base = $this->prefixo;

        foreach ($arvore->caminhos() as $caminho) {
            if (str_starts_with($caminho, "{$base}.dest.") || $caminho === "{$base}.dest") {
                throw new CampoNaoSuportadoNoLeiaute('No leiaute 1.01 o destinatário (dest) só existe dentro do grupo IBSCBS; informe o IBS/CBS ou use o leiaute 1.02.');
            }
        }

        foreach (['finNFSe', 'indDest'] as $campo) {
            $valor = $arvore->obterTexto("{$base}.{$campo}");
            if ($valor === null) {
                continue;
            }
            if ($valor !== '0') {
                throw new CampoNaoSuportadoNoLeiaute("No leiaute 1.01 o campo {$campo} só existe dentro do grupo IBSCBS; com valor {$valor} é preciso informar o IBS/CBS ou usar o leiaute 1.02.");
            }
            $arvore = $arvore->sem("{$base}.{$campo}");
        }

        return $arvore;
    }
}
