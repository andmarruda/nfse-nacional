<?php

declare(strict_types=1);

namespace Andmarruda\NfseNacional\Dominio\Erros;

use Throwable;

/**
 * O fisco recusou o documento. A Sefin devolve todos os apontamentos de uma vez.
 */
class RejeicaoFiscal extends NfseException
{
    /** @var list<Apontamento> */
    private readonly array $apontamentos;

    /**
     * @param  list<Apontamento>  $apontamentos
     * @param  array<string, scalar|null>  $contexto
     */
    public function __construct(
        array $apontamentos,
        public readonly ?string $idDps = null,
        array $contexto = [],
        ?string $correlacao = null,
        ?Throwable $previous = null,
    ) {
        $this->apontamentos = $apontamentos;
        $mensagem = $apontamentos === []
            ? 'Documento rejeitado pelo fisco.'
            : implode('; ', array_map(static fn(Apontamento $a): string => (string) $a, $apontamentos));

        parent::__construct($mensagem, $contexto, $correlacao, $previous);
    }

    /**
     * @return list<Apontamento>
     */
    public function apontamentos(): array
    {
        return $this->apontamentos;
    }

    /**
     * @return list<string>
     */
    public function codigos(): array
    {
        return array_map(static fn(Apontamento $a): string => $a->codigo, $this->apontamentos);
    }

    public function tem(string $codigo): bool
    {
        return in_array($codigo, $this->codigos(), true);
    }
}
