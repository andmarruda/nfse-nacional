<?php

declare(strict_types=1);

namespace Andmarruda\NfseNacional\Dominio\Leiaute;

use Closure;

/**
 * Vários campos canônicos que viram um só no leiaute (ou o contrário).
 * Exemplo do 1.02: `vDedRed` + `gReeRepRes` → `vAjusteBC`.
 */
final readonly class FundirGrupo implements Ajuste
{
    /**
     * @param  list<string>  $origens  caminhos canônicos
     * @param  string  $destino  caminho no leiaute
     * @param  Closure(list<?string>): ?string  $fundir  recebe o texto de cada origem (ou null) e devolve o do destino
     * @param  Closure(?string): list<?string>  $separar  inverso, usado ao ler XML
     */
    public function __construct(
        public array $origens,
        public string $destino,
        private Closure $fundir,
        private Closure $separar,
    ) {}

    public function aplicar(ArvoreDeCampos $arvore): ArvoreDeCampos
    {
        if (! array_filter($this->origens, $arvore->tem(...))) {
            return $arvore;
        }

        $textos = array_map($arvore->obterTexto(...), $this->origens);
        foreach ($this->origens as $origem) {
            $arvore = $arvore->sem($origem);
        }
        $fundido = ($this->fundir)($textos);

        return $fundido === null ? $arvore : $arvore->com($this->destino, $fundido);
    }

    public function reverter(ArvoreDeCampos $arvore): ArvoreDeCampos
    {
        if (! $arvore->tem($this->destino)) {
            return $arvore;
        }

        $partes = ($this->separar)($arvore->obterTexto($this->destino));
        $arvore = $arvore->sem($this->destino);
        foreach ($this->origens as $i => $origem) {
            $parte = $partes[$i] ?? null;
            if ($parte !== null) {
                $arvore = $arvore->com($origem, $parte);
            }
        }

        return $arvore;
    }
}
