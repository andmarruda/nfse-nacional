<?php

declare(strict_types=1);

namespace Andmarruda\NfseNacional\Dominio\Leiaute;

use Andmarruda\NfseNacional\Dominio\Erros\CampoNaoSuportadoNoLeiaute;

/** Campo (ou grupo) sem equivalente neste leiaute: usá-lo falha antes de qualquer envio. */
final readonly class CampoIndisponivel implements Ajuste
{
    public function __construct(public string $caminho, public string $motivo) {}

    public function aplicar(ArvoreDeCampos $arvore): ArvoreDeCampos
    {
        if ($arvore->tem($this->caminho)) {
            throw new CampoNaoSuportadoNoLeiaute("O campo {$this->caminho} não existe neste leiaute: {$this->motivo}.");
        }

        return $arvore;
    }

    public function reverter(ArvoreDeCampos $arvore): ArvoreDeCampos
    {
        return $arvore;
    }
}
