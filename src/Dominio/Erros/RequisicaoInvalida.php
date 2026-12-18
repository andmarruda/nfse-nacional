<?php

declare(strict_types=1);

namespace Andmarruda\NfseNacional\Dominio\Erros;

use Throwable;

/**
 * 400 numa consulta: o servidor recusou o pedido (por exemplo, chave que não tem 50 números).
 * Corrigir o pedido; repetir igual não adianta.
 */
class RequisicaoInvalida extends NfseException
{
    /** @var list<Apontamento> */
    private readonly array $apontamentos;

    /**
     * @param  list<Apontamento>  $apontamentos
     * @param  array<string, scalar|null>  $contexto
     */
    public function __construct(
        array $apontamentos = [],
        string $mensagem = '',
        array $contexto = [],
        ?string $correlacao = null,
        ?Throwable $previous = null,
    ) {
        $this->apontamentos = $apontamentos;
        $texto = $apontamentos === []
            ? ($mensagem !== '' ? $mensagem : 'Requisição recusada pelo servidor.')
            : implode('; ', array_map(static fn(Apontamento $a): string => (string) $a, $apontamentos));

        parent::__construct($texto, $contexto, $correlacao, $previous);
    }

    /**
     * @return list<Apontamento>
     */
    public function apontamentos(): array
    {
        return $this->apontamentos;
    }
}
