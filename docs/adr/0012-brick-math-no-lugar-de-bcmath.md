# ADR-0012: `brick/math` no lugar de `bcmath`

**Situação:** aceita · **Data:** 17/12/2026 · **Substitui parcialmente:** ADR-0005 (apenas o
mecanismo de cálculo)

## Contexto

O ADR-0005 manda calcular `Dinheiro` e `Aliquota` com `bcmath`. A extensão não vem em todo PHP
(imagens oficiais do Docker e muitas hospedagens não a trazem) e a falta dela só aparece em
tempo de execução. O Laravel já instala `brick/math` (via `ramsey/uuid`), então a dependência
não custa nada a quem usa o pacote.

## Decisão

- `Dinheiro` e `Aliquota` continuam guardando **texto decimal** e sem `float` (o resto do
  ADR-0005 permanece).
- Os cálculos e o arredondamento usam `brick/math` (`BigDecimal`, `RoundingMode`).
- `ext-bcmath` não é exigida. `brick/math` entra no `require` na T-010.

## Consequências

- Menos requisitos de ambiente; comportamento idêntico em qualquer instalação.
- Arredondamento explícito com `RoundingMode`, o que deixa o "meio para cima" legível.
- Um pacote a mais declarado no `composer.json`, já presente em qualquer projeto Laravel.
