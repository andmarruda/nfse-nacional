# ADR-0002: Domínio e API pública em português

**Situação:** aceita · **Data:** 17/12/2026

## Contexto

O vocabulário fiscal não tem tradução estável: DPS, NFS-e, tomador, intermediário, competência,
alíquota, retenção. Os manuais, os XSD e as mensagens de rejeição estão em português. Quem usa o
pacote é desenvolvedor brasileiro lendo esses documentos.

## Decisão

- Classes, métodos e propriedades do **domínio e da API pública** em português, sem acento:
  `Nfse::emitir()`, `Dps`, `Tomador`, `MotivoCancelamento`.
- Nomes de campos do XML ficam **idênticos aos do leiaute** quando expostos de forma crua
  (`cTribNac`, `vServ`), para busca direta no manual.
- Termos técnicos genéricos ficam em inglês quando são convenção do ecossistema:
  `ServiceProvider`, `Facade`, `Job`, `Repository` em nomes de classe do Laravel, `fake()`.
- Documentação e mensagens de exceção em português.

## Consequências

- Quem lê uma rejeição `E0625` e procura "alíquota" acha o método certo.
- Mistura de idiomas na camada Laravel é inevitável e fica restrita a ela.
