<?php

declare(strict_types=1);

namespace Andmarruda\NfseNacional\Dominio\Valores;

use Andmarruda\NfseNacional\Dominio\Erros\ErroDeValidacao;

/**
 * Id do pedido de registro de evento: `PRE` + chave(50) + tipo do evento(6). 59 caracteres.
 *
 * O XSD (`TSIdPedRegEvt`, todos os pacotes) fixa o padrão em 56 caracteres depois de `PRE`, ou seja
 * chave + tipo; o texto de documentação do tipo cita também `nPedRegEvento`, mas padrão e
 * `maxLength` (59) o excluem. Vale o padrão.
 */
final readonly class IdPedidoEvento
{
    private function __construct(private ChaveAcesso $chave, private string $tipo) {}

    public static function montar(ChaveAcesso $chave, string $tipoDoEvento): self
    {
        if (preg_match('/^\d{6}$/D', $tipoDoEvento) !== 1) {
            throw new ErroDeValidacao("Tipo de evento inválido: '{$tipoDoEvento}'. São 6 dígitos.");
        }

        return new self($chave, $tipoDoEvento);
    }

    public static function de(string $texto): self
    {
        if (! str_starts_with($texto, 'PRE') || strlen($texto) !== 59 || preg_match('/^\d{6}$/D', substr($texto, 53)) !== 1) {
            throw new ErroDeValidacao("Id de pedido de evento inválido: '{$texto}'. Esperado PRE + chave de 50 + tipo de 6 dígitos.");
        }

        return new self(ChaveAcesso::de(substr($texto, 3, 50)), substr($texto, 53));
    }

    public function chave(): ChaveAcesso
    {
        return $this->chave;
    }

    public function tipoDoEvento(): string
    {
        return $this->tipo;
    }

    public function valor(): string
    {
        return 'PRE' . $this->chave->valor() . $this->tipo;
    }

    public function __toString(): string
    {
        return $this->valor();
    }
}
