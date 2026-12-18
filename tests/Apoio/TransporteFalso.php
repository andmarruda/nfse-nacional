<?php

declare(strict_types=1);

namespace Andmarruda\NfseNacional\Tests\Apoio;

use Andmarruda\NfseNacional\Dominio\Certificado\Certificado;
use Andmarruda\NfseNacional\Dominio\Contratos\Transporte;
use Andmarruda\NfseNacional\Dominio\Transporte\Requisicao;
use Andmarruda\NfseNacional\Dominio\Transporte\Resposta;
use Throwable;

/** Devolve, em ordem, respostas ou exceções, contando as chamadas. */
final class TransporteFalso implements Transporte
{
    public int $chamadas = 0;

    /** @var list<Requisicao> */
    public array $recebidas = [];

    /**
     * @param  list<Resposta|Throwable>  $roteiro
     */
    public function __construct(private array $roteiro) {}

    public function enviar(Requisicao $requisicao, Certificado $certificado): Resposta
    {
        $this->chamadas++;
        $this->recebidas[] = $requisicao;
        $proximo = array_shift($this->roteiro) ?? new Resposta(200);

        if ($proximo instanceof Throwable) {
            throw $proximo;
        }

        return $proximo;
    }
}
