# ADR-0006: Situação da nota calculada pelos eventos

**Situação:** aceita · **Data:** 17/12/2026

## Contexto

O XML da NFS-e é imutável depois de autorizado. Uma nota cancelada continua com `cStat 100`.
Cancelamento, substituição, bloqueio e manifestações são **eventos** separados. Além disso o ADN
recebe os eventos com atraso (de segundos a horas).

## Decisão

- `Situacao` é um valor derivado: função pura de `(Nfse, Evento[])`.
- Situações: `Valida`, `Cancelada`, `Substituida`, `CancelamentoEmAnalise`, `Bloqueada`,
  `NaoEncontrada`.
- `Nfse::situacao($chave)` busca os eventos (ADN, com opção de conferir na Sefin) e aplica a
  função. Com persistência ligada, a situação local é atualizada quando o próprio pacote registra
  um evento e quando a distribuição traz eventos.
- A documentação e o nome dos métodos deixam claro que resultado do ADN logo após uma operação
  pode estar atrasado.

## Consequências

- Ninguém lê `cStat` para decidir se a nota vale.
- A regra de derivação é testável sem rede, com combinações de eventos.
