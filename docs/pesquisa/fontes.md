# Fontes e grau de confiança

Pesquisa feita em **17/12/2026**. A plataforma muda rápido (três leiautes em 2026), então cada
afirmação dos documentos deste repositório carrega uma destas marcas:

| Marca | Significado |
|---|---|
| `[OFICIAL]` | Está em documento, Swagger, XSD ou notícia publicada em gov.br/nfse |
| `[CAMPO]` | Relato de quem integrou em produção (repositórios de terceiros). Útil, mas **não verificado por nós** |
| `[VERIFICAR]` | Lacuna ou conflito entre fontes. Resolver antes de codificar a parte afetada |

## Oficiais

| Documento | Onde | Observação |
|---|---|---|
| Manual dos Contribuintes, Emissor Público Nacional, API (v1.0 de 17/03/2025; há v1.2 de out/2025) | gov.br/nfse → Biblioteca → Documentação técnica → Documentação atual | É o PDF que originou este projeto. Descreve as APIs em alto nível; os contratos reais estão no Swagger |
| Manual dos Contribuintes, APIs ADN (v1.0 de 12/02/2026) | idem | Distribuição por NSU e eventos por chave |
| Página "APIs - Prod. Restrita e Produção" | gov.br/nfse/pt-br/biblioteca/documentacao-tecnica/apis-prod-restrita-e-producao | Lista de todos os Swaggers, inclusive os `v2` |
| Página "Atualizações e Implantações" | gov.br/nfse/pt-br/biblioteca/documentacao-tecnica/atualizacoes-e-implantacoes | Cronograma de releases. **Consultar antes de cada release do pacote** |
| Esquemas XSD v1.01 (pacote de 09/02/2026, republicado em 27/07/2026 com CNPJ alfanumérico) | Documentação atual | Leiaute dos endpoints `v1` em produção (NT 004) |
| Esquemas XSD de produção restrita (20/10/2026 e 24/11/2026) | Documentação técnica (homologação/testes) | Releases 1 e 2 da NT 009 |
| NT 009 v1.02 (Ato Técnico Conjunto nº 13, de 30/11/2026) e Anexo VI v1.04.02 | Biblioteca → RTC | Leiaute 1.02, IBS/CBS, nova formação da chave |
| NT 008 v1.02 (14/07/2026) | Biblioteca → RTC | Leiaute do DANFSe e suspensão da API de geração |
| Anexos A, B, C, I, II, III, IV, V | Documentação atual | Tabelas de domínio, leiautes e regras de negócio (planilhas) |
| Swaggers (exigem certificado ICP-Brasil para abrir) | ver `inventario-api.md` | Snapshots em `docs/referencia/openapi/` |

## De terceiros (consulta, não cópia)

| Repositório | Commit lido | Para quê |
|---|---|---|
| `rafael-negrao/nfse-nacional-service` (Java) | `5854102` (30/11/2026) | Origem dos snapshots OpenAPI; guia de uso com relatos de produção; cópia dos XSD e anexos oficiais em `doc/` |
| `nfse-nacional/nfse-php` (PHP) | `e6d2439` (10/12/2026) | Referência de leiaute em PHP; cópia da NT 009 v1.02 em `references/` |
| `Fm-s/open-nfse` (TypeScript), issue #4 | 07/12/2026 | Resumo da entrada da v1.02 em produção |

Nenhum código desses projetos foi copiado. Se algum trecho for reaproveitado no futuro, conferir a
licença antes (o repositório Java não tinha arquivo de licença na data da leitura).

## O que não foi possível obter nesta sessão

O ambiente em que o planejamento foi feito não alcança `gov.br` pelo terminal e os Swaggers exigem
certificado. Ficaram de fora, e viram a tarefa **T-002**:

- pacote XSD da versão **1.02** e Anexo I da 1.02;
- Swaggers `v2` da Sefin e do ADN;
- Swaggers de ADN Municípios, CNC Município e CNC Consulta;
- Swagger da API DANFSe (só para registro histórico; a API está suspensa);
- Anexo II (eventos) lido célula a célula. Os tipos de evento vieram do XSD.
