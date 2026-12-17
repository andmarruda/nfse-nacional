# nfse-nacional

Pacote Laravel para a **NFS-e de padrão nacional** (Emissor Nacional, Sefin Nacional e ADN):
emitir, consultar, cancelar, substituir, manifestar, sincronizar notas emitidas e recebidas,
consultar parâmetros municipais e gerar o DANFSe.

> **Situação: planejamento concluído, implementação não iniciada.** Ainda não há código
> instalável. O plano completo está em [`docs/`](docs/).

## Objetivos

1. **Simples de usar.** Emitir uma nota comum em poucas linhas, sem conhecer XML, assinatura ou
   compactação. Ver [`SPEC-01`](docs/specs/SPEC-01-api-publica.md).
2. **Arquitetura evolutiva.** O padrão nacional mudou de leiaute três vezes em 2026. Endpoints e
   vigências são configuração, o leiaute é uma estratégia gerada do XSD, e as propriedades
   importantes são verificadas por testes a cada mudança. Ver
   [`arquitetura`](docs/arquitetura/visao-geral.md) e
   [`fitness functions`](docs/arquitetura/fitness-functions.md).
3. **100% dos recursos.** Tudo o que o Sistema Nacional expõe está inventariado em
   [`inventario-api.md`](docs/pesquisa/inventario-api.md), e um teste compara o pacote com os
   contratos oficiais.

## Mapa da documentação

| Pasta | Conteúdo |
|---|---|
| [`docs/pesquisa`](docs/pesquisa) | Fontes, inventário de recursos da API, armadilhas conhecidas |
| [`docs/arquitetura`](docs/arquitetura) | Visão geral e fitness functions |
| [`docs/adr`](docs/adr) | Decisões de arquitetura |
| [`docs/specs`](docs/specs) | Especificação de cada parte |
| [`docs/tasks`](docs/tasks) | Plano de execução, tarefa a tarefa |
| [`docs/referencia`](docs/referencia) | Contratos OpenAPI oficiais |

Para executar o plano: [`AGENTS.md`](AGENTS.md) e [`docs/tasks/README.md`](docs/tasks/README.md).
