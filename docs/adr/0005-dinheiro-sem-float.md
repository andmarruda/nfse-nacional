# ADR-0005: Valores monetários como decimal em texto

**Situação:** aceita (a parte de `bcmath` foi substituída pelo [ADR-0012](0012-brick-math-no-lugar-de-bcmath.md)) · **Data:** 17/12/2026

## Contexto

O XSD exige valores com exatamente duas casas (`1-15V2`) e alíquotas com casas fixas. `float` em
PHP produz `0.1 + 0.2 = 0.30000000000000004` e uma nota rejeitada, ou pior, aceita com centavo
errado.

## Decisão

- Tipos `Dinheiro` e `Aliquota` guardam o valor como **texto decimal** e operam com `bcmath`.
- Construtores aceitam `string` e `int` (centavos, via método nomeado). `float` não é aceito em
  nenhuma assinatura pública.
- Arredondamento é sempre explícito (meio para cima, por padrão) e acontece ao construir.

## Consequências

- Exige a extensão `bcmath`.
- `->valor('1500.00')` em vez de `->valor(1500.0)`. Um pouco menos cômodo, sem surpresa de
  centavos. Verificado pela FF-08.
