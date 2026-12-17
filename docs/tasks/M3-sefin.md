# M3: Sefin Nacional, emissão e consultas

## T-030: Cliente Sefin, emissão e consultas

**Ler:** SPEC-06 (`ClienteSefin`), `referencia/openapi/sefin-nacional.json`, SPEC-12.

**Entregas**

- `Infra\Sefin\ClienteSefin` com `emitir`, `consultarNfse`, `consultarDps`, `existeDps`,
  `emitirPorDecisaoJudicial` (este último só a chamada; o caso de uso é a T-080).
- DTOs de resposta do domínio.
- Mapeamento de status da SPEC-06, normalizando `erros[]` e `erro{}`.
- Fixtures JSON em `tests/Fixtures/sefin/` para cada status documentado no Swagger, montadas a
  partir dos schemas (`NFSePostResponseSucesso`, `NFSePostResponseErro`, `ResponseErro`, …).

**Aceite**

- Um teste por operação × status.
- `consultarDps` com 404 devolve `gerada = false`; com 200 e chave ausente devolve
  `gerada = true, chave = null` (A-34).
- Corpo que não é JSON em 4xx/5xx vira exceção com o corpo truncado, sem estourar.
- FF-01 continua verde e as operações R-01 a R-04 e R-09 têm método correspondente (teste liga
  `Operacao` → método do cliente por reflexão, para nenhuma operação `ativa` ficar sem código).

---

## T-031: Sequência de DPS

**Ler:** ADR-0007, SPEC-05 (preenchimento automático), A-17.

**Entregas:** contrato `SequenciaDeDps::proximo(Emitente, Ambiente, serie): int`; driver
`memoria` (testes) e `cache` com trava (`Cache::lock`). O driver `banco` vem na T-062.

**Aceite:** concorrência simulada não repete número; números de ambientes e séries diferentes
são independentes.

---

## T-032: Caso de uso de emissão, com reconciliação

**Ler:** SPEC-06 (`EmitirNfse`), ADR-0007, `arquitetura/visao-geral.md` (fluxo), A-10 a A-13.

**Entregas**

- `Aplicacao\EmitirNfse`.
- `PreenchedorDeDps`: os padrões automáticos da SPEC-05, com relógio injetável e fuso
  `America/Sao_Paulo`.
- Contrato `RegistroDeTentativas` com driver nulo (o de banco vem na T-062).
- Eventos de domínio `NfseEmitida`, `EmissaoRejeitada`.

**Aceite**

- Os quatro desfechos da SPEC-06, com transporte falso.
- Em nenhum desfecho série ou número mudam entre a primeira tentativa e a reconciliação.
- `dhEmi`: recuo aplicado; às 00:00:20 não cruza para o dia anterior; servidor em UTC às 23h de
  Brasília gera competência do dia de Brasília.
- `tpAmb` do XML é sempre o do contexto.
- A ordem dos passos é afirmada: XSD antes de assinar; registro da tentativa antes do `POST`.

---

## T-033: Casos de uso de consulta

**Ler:** SPEC-06 (consultas).

**Entregas:** `ConsultarNfse`, `ConsultarDps`, `ExisteDps`.

**Aceite:** NFS-e devolvida é lida com o leiaute detectado; erros mapeados conforme SPEC-12.

---

## T-034: Catálogo de rejeições e dicas

**Ler:** SPEC-12 (`RejeicaoFiscal`), SPEC-14, `pesquisa/armadilhas.md`.

**Entregas**

- `resources/catalogos/rejeicoes.php`: código → descrição oficial (dos Anexos I e II, abas RN,
  via importador da T-027) e dica do pacote quando houver.
- Dicas iniciais só para os códigos citados em `armadilhas.md`, cada uma com a marca de origem.
- `RejeicaoFiscal::dica()`.

**Aceite:** código conhecido devolve dica; desconhecido devolve `null`; nenhuma dica afirma algo
que não esteja nos anexos ou em `armadilhas.md`.
