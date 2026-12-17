# ADR-0007: Emissão idempotente pelo Id da DPS

**Situação:** aceita · **Data:** 17/12/2026

## Contexto

A emissão é síncrona. Se a conexão cai depois do envio, o chamador não sabe se a nota foi gerada.
Reenviar com outro número duplica a nota fiscal. Reenviar com o mesmo número é seguro, e existe
`GET /dps/{id}` para perguntar se a DPS já virou NFS-e.

## Decisão

- Série e número são definidos **antes** do envio e nunca trocados numa repetição.
- Com persistência ligada, a tentativa é gravada antes do `POST`, com o Id da DPS e estado
  `enviando`.
- Em falha de transporte (timeout, conexão, 5xx), o caso de uso consulta `GET /dps/{id}`:
  - nota existe → busca pela chave e devolve como sucesso;
  - nota não existe → lança `FalhaDeTransporte`, marcada como segura para repetir.
- A numeração vem de um contrato `SequenciaDeDps`. A implementação padrão usa tabela com trava de
  linha. Número consumido por tentativa rejeitada **não** é reaproveitado automaticamente (a
  rejeição não gera nota, mas reutilizar exige decisão do usuário).
- Um job `ReconciliarEmissoes` resolve tentativas que ficaram em `enviando`.

## Consequências

- Não há nota duplicada por repetição.
- A emissão pode fazer uma chamada extra no caminho de erro.
- Sem persistência, a garantia depende de o usuário informar série e número e guardar o Id.
