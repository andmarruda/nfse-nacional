<?php

declare(strict_types=1);

namespace Andmarruda\NfseNacional\Dominio\Valores;

use Andmarruda\NfseNacional\Dominio\Erros\ErroDeValidacao;

/**
 * Id do evento: `EVT` + chave(50) + tipo do evento(6) + nPedRegEvento(3). 62 caracteres.
 */
final readonly class IdEvento
{
    private function __construct(private ChaveAcesso $chave, private string $tipo, private string $sequencia) {}

    public static function montar(ChaveAcesso $chave, string $tipoDoEvento, int|string $nPedRegEvento): self
    {
        if (preg_match('/^\d{6}$/D', $tipoDoEvento) !== 1) {
            throw new ErroDeValidacao("Tipo de evento inválido: '{$tipoDoEvento}'. São 6 dígitos.");
        }

        $numero = (string) $nPedRegEvento;
        if (preg_match('/^\d{1,3}$/D', $numero) !== 1) {
            throw new ErroDeValidacao("Número do pedido de registro do evento inválido: '{$numero}'. São de 1 a 3 dígitos.");
        }

        return new self($chave, $tipoDoEvento, str_pad($numero, 3, '0', STR_PAD_LEFT));
    }

    public static function de(string $texto): self
    {
        if (! str_starts_with($texto, 'EVT') || strlen($texto) !== 62 || preg_match('/^\d{9}$/D', substr($texto, 53)) !== 1) {
            throw new ErroDeValidacao("Id de evento inválido: '{$texto}'. Esperado EVT + chave de 50 + tipo de 6 + número de 3 dígitos.");
        }

        return new self(ChaveAcesso::de(substr($texto, 3, 50)), substr($texto, 53, 6), substr($texto, 59, 3));
    }

    public function chave(): ChaveAcesso
    {
        return $this->chave;
    }

    public function tipoDoEvento(): string
    {
        return $this->tipo;
    }

    /** `nPedRegEvento` com 3 posições. */
    public function sequencia(): string
    {
        return $this->sequencia;
    }

    public function valor(): string
    {
        return 'EVT' . $this->chave->valor() . $this->tipo . $this->sequencia;
    }

    public function __toString(): string
    {
        return $this->valor();
    }
}
