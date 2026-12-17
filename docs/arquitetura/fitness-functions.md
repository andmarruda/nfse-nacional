# Fitness functions

Arquitetura evolutiva só existe se as propriedades que importam forem **verificadas por máquina a
cada mudança**. Cada função abaixo é um teste ou verificação que roda no CI. Se uma delas ficar
vermelha, a mudança não entra.

| ID | Propriedade protegida | Como é verificada | Entra em |
|---|---|---|---|
| FF-01 | **Cobertura de 100% da API.** Todo método + path dos Swaggers em `docs/referencia/openapi/` está no catálogo de operações do pacote, ou numa lista de exclusões com motivo | Teste que lê os JSON e compara com `CatalogoDeOperacoes` | T-005 |
| FF-02 | **Direção das dependências.** `Dominio` não importa `Illuminate`, `Infra`, `Aplicacao` nem `Laravel`. `Aplicacao` não importa `Infra` nem `Laravel`. Nada fora de `Laravel/` usa fachadas ou helpers globais | Testes de arquitetura do Pest (`arch()`), mais Deptrac se necessário | T-004 |
| FF-03 | **Todo XML gerado é válido.** Cada fixture de DPS e de pedido de evento valida contra o XSD de cada leiaute suportado | Teste parametrizado: fixtures × leiautes | T-021 |
| FF-04 | **Todo tipo de evento do XSD tem classe.** Os elementos `eNNNNNN` de `tiposEventos` batem com os casos de `TipoEvento` | Teste que lê o XSD | T-040 |
| FF-05 | **Leiaute novo não quebra leitura antiga.** XMLs reais de NFS-e e eventos de cada leiaute (anonimizados) continuam sendo lidos | Teste de fixtures em `tests/Fixtures/xml/<leiaute>/` | T-023 |
| FF-06 | **Metadados em dia com o XSD.** Rodar o gerador sobre `resources/xsd` não altera `resources/leiautes` | Passo de CI: gerar e `git diff --exit-code` | T-020 |
| FF-07 | **Contrato público estável.** Assinaturas de `Facades\Nfse`, contratos e DTOs públicos não mudam sem mudança de versão maior | Snapshot da API pública comparado no CI | T-064 |
| FF-08 | **Sem `float` em dinheiro.** Nenhum parâmetro ou propriedade monetária é `float` | Regra de arquitetura + PHPStan | T-010 |
| FF-09 | **Sem segredo em log.** Senha de certificado, chave privada e PFX nunca aparecem em log, exceção ou `dd` | Teste que provoca erros e inspeciona mensagens; `#[SensitiveParameter]` | T-011 |
| FF-10 | **Qualidade estática.** PHPStan no nível máximo, Pint, cobertura de testes ≥ 90% em `Dominio` e `Aplicacao` | CI | T-001 |
| FF-11 | **Compatibilidade.** Matriz PHP × Laravel suportada passa inteira | CI em matriz | T-001 |
| FF-12 | **Tabela de vigência coerente.** Para cada ambiente e geração de endpoint existe exatamente um leiaute em qualquer data | Teste de propriedade sobre a configuração | T-022 |

## Como usar ao evoluir

- **Saiu nota técnica com XSD novo:** adicionar o pacote em `resources/xsd`, rodar o gerador,
  criar o `Leiaute`. FF-03, FF-05, FF-06 e FF-12 dizem o que faltou.
- **O governo publicou endpoint novo:** recapturar o Swagger. A FF-01 falha listando exatamente o
  que não está coberto.
- **Evento novo no XSD:** a FF-04 falha com o código que falta.
- **Refatoração interna:** a FF-02 e a FF-07 garantem que a forma externa e as fronteiras ficaram
  iguais.
