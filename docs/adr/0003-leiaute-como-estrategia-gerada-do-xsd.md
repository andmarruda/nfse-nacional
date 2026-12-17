# ADR-0003: Leiaute como estratégia, com metadados gerados do XSD

**Situação:** aceita · **Data:** 17/12/2026

## Contexto

O leiaute da DPS tem 73 tipos complexos e centenas de campos. Em 2026 houve o leiaute da NT 004
(fevereiro), dois pacotes intermediários de produção restrita e o 1.02 da NT 009, e está previsto
um release 4. Entre versões, campos mudam de posição (`finNFSe`, `CST`, `cClassTrib`), grupos se
fundem (`vDedRed` + `gReeRepRes` → `vAjusteBC`) e a chave mudou de formação. Duas versões convivem
em produção, em endpoints diferentes.

Alternativas consideradas:

1. **Uma classe por elemento, escrita à mão.** Cobertura total custa centenas de classes por
   versão. Cada nota técnica vira semanas de trabalho.
2. **Classes geradas do XSD por versão.** Cobertura total barata, mas a API pública muda de
   namespace a cada versão e o usuário reescreve código.
3. **Modelo de domínio único + metadados por versão.** Escolhida.

## Decisão

- O `Dps` do domínio é uma árvore de valores endereçada por caminho (`serv.cServ.cTribNac`),
  com métodos fluentes tipados para o que é comum e um acesso genérico (`campo()`) para todo o
  resto. É independente de versão.
- Uma ferramenta de desenvolvimento (`tools/gerar-leiaute`) lê cada pacote XSD e grava metadados
  em `resources/leiautes/<versão>.php`: ordem dos elementos, tipo, ocorrência, restrições.
- Cada versão tem uma classe `Leiaute` que serializa e lê usando os metadados, mais uma lista
  explícita de **ajustes** para o que mudou de lugar ou de forma.
- Todo XML gerado é validado contra o XSD da versão antes de ser assinado.

## Consequências

- 100% dos campos do leiaute ficam disponíveis desde o início, via `campo()`, sem escrever uma
  classe por campo. A API fluente cresce depois, pelo uso real.
- Nota técnica nova = pacote XSD + rodar gerador + ajustes + fixtures. O código do usuário não
  muda quando o campo só mudou de posição.
- O acesso genérico por caminho perde checagem estática. Mitigação: validação contra os metadados
  na hora de atribuir (caminho inexistente falha na hora, com sugestão) e XSD antes do envio.
- O gerador é código a manter. Fica fora do `src/` e é coberto pela FF-06.
