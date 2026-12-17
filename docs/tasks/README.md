# Plano de execução

Cada tarefa cabe numa sessão de trabalho e termina com testes verdes. As tarefas estão agrupadas
por marco (um arquivo por marco). Execute na ordem da tabela, salvo indicação de bloqueio.

## Como executar uma tarefa

1. Ler `AGENTS.md` (raiz) uma vez.
2. Abrir o arquivo do marco e ler a tarefa inteira, mais as specs e ADRs que ela cita.
3. Criar branch `tarefa/T-0xx-descricao-curta`.
4. Escrever os testes dos critérios de aceite, depois o código.
5. Rodar `composer verificar` (testes, PHPStan, Pint, fitness functions).
6. Atualizar a coluna **Estado** abaixo e, se algo `[VERIFICAR]` foi resolvido, corrigir o
   documento de pesquisa ou a spec no mesmo PR.
7. Um PR por tarefa.

## Definição de pronto (vale para toda tarefa)

- Critérios de aceite da tarefa cobertos por teste automatizado.
- Todas as fitness functions já implementadas continuam verdes.
- PHPStan no nível máximo sem novos itens na baseline; Pint sem diferenças.
- Sem certificado real, senha, CNPJ de terceiros ou XML fiscal não anonimizado no repositório.
- Sem chamada de rede a gov.br na suíte padrão. Testes de integração real ficam no grupo
  `integracao`, fora do CI, e leem certificado de variável de ambiente.
- API pública nova documentada no README ou em `docs/uso/`.

## Marcos e ordem

| Marco | Arquivo | Entrega |
|---|---|---|
| M0 | [M0-fundacao.md](M0-fundacao.md) | Repositório pronto para receber código, CI, catálogo de operações |
| M1 | [M1-nucleo.md](M1-nucleo.md) | Valores, certificado, assinatura, transporte, erros |
| M2 | [M2-leiaute-e-dps.md](M2-leiaute-e-dps.md) | XML da DPS válido no XSD, leitura de NFS-e |
| M3 | [M3-sefin.md](M3-sefin.md) | Emitir e consultar |
| M4 | [M4-eventos.md](M4-eventos.md) | Cancelar, substituir, manifestar, situação |
| M5 | [M5-adn.md](M5-adn.md) | Distribuição por NSU e parâmetros municipais |
| M6 | [M6-laravel.md](M6-laravel.md) | Fachada, fake, persistência, jobs, comandos |
| M7 | [M7-danfse.md](M7-danfse.md) | PDF |
| M8 | [M8-fechamento.md](M8-fechamento.md) | Decisão judicial, documentação, versão 1.0 |
| M9 | [M9-municipio.md](M9-municipio.md) | APIs de município (pós-1.0) |

**Ordem recomendada:** M0 → M1 → M2 (sem T-028) → M3 → **T-060 e T-061** → M4 → M5 → resto do M6
→ T-028 assim que a T-002 entregar o XSD 1.02 → M7 → M8 → M9.

Por que T-060 e T-061 sobem: logo depois do M3 já existe uma fatia de ponta a ponta
(`Nfse::emitir()` com `fake()`), que valida a ergonomia da SPEC-01 antes de construir o resto em
cima dela. Por que T-028 não espera o fim: os endpoints v1 têm desligamento anunciado sem data, e
a adequação ao 1.02 é recomendada até 01/01/2027. Ela só não vem antes porque depende de
artefato que o planejamento não conseguiu baixar.

## Estado

| ID | Tarefa | Depende de | Estado |
|---|---|---|---|
| T-001 | Esqueleto do pacote e CI | | feito (PHPStan só roda no CI; ver PR) |
| T-002 | Artefatos oficiais (XSD, Swaggers v2, anexos) | **ação do Anderson** | parcial: XSD 1.00, 1.01 e prodrest 20/10/2026 e anexos versionados de origem provisória; faltam XSD 1.02, Swaggers v2 e data de desligamento da v1 |
| T-003 | Roteiro de validação em produção restrita | **certificado A1** | pendente |
| T-004 | Testes de arquitetura (FF-02) | T-001 | pendente |
| T-005 | Configuração, ambientes e catálogo de operações (FF-01) | T-001 | pendente |
| T-010 | Objetos de valor (FF-08) | T-001 | pendente |
| T-011 | Certificado e emitentes por configuração (FF-09) | T-015 | pendente |
| T-012 | Assinador XMLDSIG e ADR-0010 | T-011, T-013 | pendente |
| T-013 | Codec e leitura segura de XML | T-015 | pendente |
| T-014 | Transporte mTLS e decoradores | T-011, T-015 | pendente |
| T-015 | Hierarquia de erros | T-001 | pendente |
| T-020 | Gerador de metadados de leiaute (FF-06) | T-001 | pendente |
| T-021 | Leiaute guiado por metadados, validador XSD, leiaute 1.01 (FF-03) | T-020, T-013 | pendente |
| T-022 | Resolvedor de leiaute (FF-12) | T-021, T-005 | pendente |
| T-023 | Leitura de NFS-e e fixtures de XML (FF-05) | T-021, T-024 | pendente |
| T-024 | Identificadores | T-010 | pendente |
| T-025 | `Dps`: árvore, `campo()`, API fluente, enums | T-021, T-024 | pendente |
| T-026 | Fixtures de DPS | T-025 | pendente |
| T-027 | Catálogos de domínio | T-001 | pendente |
| T-028 | Leiaute 1.02 (NT 009) | T-002, T-026 | bloqueada |
| T-030 | Cliente Sefin: emissão e consultas | T-014, T-005 | pendente |
| T-031 | Sequência de DPS | T-024 | pendente |
| T-032 | Caso de uso de emissão, com reconciliação | T-030, T-031, T-025, T-012, T-022 | pendente |
| T-033 | Casos de uso de consulta | T-030, T-023 | pendente |
| T-034 | Catálogo de rejeições e dicas | T-015 | pendente |
| T-040 | Tipos de evento, pedidos e motivos (FF-04) | T-024 | pendente |
| T-041 | Serialização e leitura de eventos | T-040, T-021 | pendente |
| T-042 | Registro e consulta de eventos na Sefin | T-041, T-030, T-012 | pendente |
| T-043 | Calculadora de situação | T-040 | pendente |
| T-044 | Substituição | T-032, T-043 | pendente |
| T-050 | Cliente ADN Contribuintes | T-014, T-005 | pendente |
| T-051 | Sincronização por NSU e cursor | T-050, T-023, T-041 | pendente |
| T-052 | Cliente ADN Parâmetros Municipais | T-014, T-005 | pendente |
| T-060 | ServiceProvider, gerente e fachada | T-032, T-033 | pendente |
| T-061 | `Nfse::fake()` | T-060 | pendente |
| T-062 | Persistência | T-060 | pendente |
| T-063 | Jobs, eventos e comandos | T-062, T-051 | pendente |
| T-064 | Aceitação da SPEC-01 e congelamento da API (FF-07) | T-061, T-042, T-051, T-052 | pendente |
| T-070 | NT 008: spec do leiaute do DANFSe e ADR-0011 | T-002 (NT 008) | pendente |
| T-071 | DANFSe: driver local | T-070, T-023 | pendente |
| T-072 | DANFSe: API fluente e driver ADN | T-071, T-060 | pendente |
| T-080 | Emissão por decisão judicial | T-032, T-002 | pendente |
| T-081 | Release 4 da NT 009 e revisão de vigências | T-028 | pendente |
| T-082 | Documentação de uso | T-064, T-072 | pendente |
| T-083 | Versão 1.0 | tudo de M0 a M8 | pendente |
| T-090 | Município: Swaggers, manuais e reescrita da SPEC-13 | **e-CNPJ de município** | bloqueada |
| T-091 | Município: compartilhamento e distribuição | T-090 | bloqueada |
| T-092 | Município: CNC | T-090 | bloqueada |
| T-093 | Município: manutenção de parâmetros | T-090 | bloqueada |
| T-094 | Município: eventos de ofício e análise fiscal | T-090, T-042 | bloqueada |

## Decisões que dependem do Anderson

Nenhuma trava o início (M0 a M3 andam com os padrões abaixo), mas mudam detalhes.

| # | Decisão | Padrão adotado no plano |
|---|---|---|
| D-1 | Nome no Composer e namespace | `andmarruda/nfse-nacional`, `Andmarruda\NfseNacional`. Alternativa: `sysborg/...` |
| D-2 | Licença | MIT |
| D-3 | Versões mínimas | PHP ^8.3 (alvo e CI até 8.5); Laravel 12 e 13; PostgreSQL 19 como alvo da persistência (T-062) |
| D-4 | APIs de município na 1.0 ou depois | Depois (M9), ver ADR-0009 |
| D-5 | Existe certificado A1 para testar em produção restrita? | Sem ele, tudo fica validado só contra XSD e Swagger, e os itens `[VERIFICAR]` continuam abertos |
| D-6 | Persistência ligada por padrão? | Desligada; `nfse:instalar` pergunta |
