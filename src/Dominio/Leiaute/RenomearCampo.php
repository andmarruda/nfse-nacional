<?php

declare(strict_types=1);

namespace Andmarruda\NfseNacional\Dominio\Leiaute;

use Andmarruda\NfseNacional\Dominio\Erros\ErroDeConfiguracao;

/** Mesmo lugar, outro nome: `RenomearCampo('serv.cServ.cNBS', 'cNBSNovo')`. */
final readonly class RenomearCampo implements Ajuste
{
    private MoverCampo $mover;

    public function __construct(public string $caminho, public string $novoNome)
    {
        if (! ArvoreDeCampos::caminhoValido($novoNome) || str_contains($novoNome, '.') || str_contains($novoNome, '[') || $novoNome[0] === '@') {
            throw new ErroDeConfiguracao("Novo nome de campo inválido: '{$novoNome}'.");
        }

        $posicao = strrpos($caminho, '.');
        $pai = $posicao === false ? '' : substr($caminho, 0, $posicao + 1);
        $this->mover = new MoverCampo($caminho, $pai . $novoNome);
    }

    public function aplicar(ArvoreDeCampos $arvore): ArvoreDeCampos
    {
        return $this->mover->aplicar($arvore);
    }

    public function reverter(ArvoreDeCampos $arvore): ArvoreDeCampos
    {
        return $this->mover->reverter($arvore);
    }
}
