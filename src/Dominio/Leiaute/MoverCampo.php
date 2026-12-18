<?php

declare(strict_types=1);

namespace Andmarruda\NfseNacional\Dominio\Leiaute;

/** Campo (ou grupo inteiro) que mudou de lugar: `de` é o caminho canônico, `para` o do leiaute. */
final readonly class MoverCampo implements Ajuste
{
    public function __construct(public string $de, public string $para) {}

    public function aplicar(ArvoreDeCampos $arvore): ArvoreDeCampos
    {
        return $arvore->mover($this->de, $this->para);
    }

    public function reverter(ArvoreDeCampos $arvore): ArvoreDeCampos
    {
        return $arvore->mover($this->para, $this->de);
    }
}
