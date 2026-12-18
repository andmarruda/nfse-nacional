# M2: Leiaute e DPS

## T-020: Gerador de metadados de leiaute (FF-06)

**Ler:** SPEC-04 (pacotes, gerador), ADR-0003.

**Entregas**

- `resources/xsd/1.01-20260209/` com os XSD e `PROCEDENCIA.md` (origem oficial pela T-002 ou
  provisória, declarada).
- `tools/gerar-leiaute`: lê os XSD, resolve `include`, trata `sequence`, `choice`, ocorrências,
  tipos anônimos, atributos, enumerações, padrões e tamanhos; grava
  `resources/leiautes/1.01.php`.
- `composer gerar-leiautes` roda o gerador para todos os pacotes.
- Passo de CI da FF-06: gerar e `git diff --exit-code resources/leiautes`.

**Aceite**

- Determinístico.
- Testes sobre XSD mínimos de exemplo (um por construção suportada).
- Para o pacote real: o número de tipos complexos e simples nos metadados é igual ao do XSD;
  `TCInfDPS` tem os elementos na ordem do arquivo.
- Construção de XSD não suportada faz o gerador **falhar**, nunca ignorar em silêncio.

---

## T-024: Identificadores

**Ler:** SPEC-05 (identificadores), `inventario-api.md` seção 8.

**Entregas:** `ChaveAcesso`, `IdDps`, `IdNfse`, `IdPedidoEvento`, `IdEvento`, `Nsu`.

**Aceite**

- `IdDps`: montagem com preenchimento de zeros (série 5, número 15, CPF com zeros à esquerda),
  decomposição, rejeição de formatos inválidos, CNPJ alfanumérico.
- `ChaveAcesso`: aceita 50 caracteres `[0-9A-Z]`; rejeita 49, 51, minúsculas, símbolos.
- Padrões conferidos contra os `pattern` de `tiposSimples` do XSD (teste lê os metadados e
  compara, para o tipo acompanhar o leiaute).

---

## T-021: Leiaute guiado por metadados, validador XSD e leiaute 1.01 (FF-03)

**Ler:** SPEC-04 inteira, A-15, A-16.

**Entregas**

- Contrato `Leiaute`.
- `ArvoreDeCampos`: estrutura imutável caminho → valor, com suporte a grupos repetidos
  (`IBSCBS.imovel.gUnidImob[0].…`).
- `LeiauteGuiadoPorMetadados`: serialização na ordem do XSD, `choice`, opcionais, formatação por
  tipo simples; leitura XML → árvore.
- Tipos de ajuste: `MoverCampo`, `FundirGrupo`, `RenomearCampo`, `CampoIndisponivel`.
- `LeiauteV101`.
- `ValidadorXsd` com tradução de erros do libxml.

**Aceite**

- DPS mínima escrita à mão como árvore serializa e valida no XSD 1.01.
- Sem prefixo de namespace; namespace padrão correto.
- Dois ramos de um `choice` preenchidos → `ErroDeValidacao` local.
- Erros de XSD comuns saem em português com o caminho do campo e o leiaute citado.
- Teste do "leiaute 9.99" da SPEC-04.

---

## T-025: `Dps`: árvore, `campo()`, API fluente e enums

**Ler:** SPEC-05 (`Dps`), SPEC-01 (emitir).

**Entregas**

- `Dps` imutável sobre `ArvoreDeCampos`; `campo()`, `obter()`, `CampoDesconhecido` com sugestão.
- Métodos fluentes da tabela da SPEC-05. Cada um documentado em PHPDoc com o caminho do leiaute
  que preenche.
- Enums de todos os domínios fechados usados pelos fluentes, com o código oficial como valor e
  `descricao()`. Conferir cada valor no XSD (teste compara com as enumerações dos metadados).
- Construtor `IbsCbs` para o grupo IBS/CBS.
- Validação local mínima (SPEC-05).

**Atenção (revisada na execução):** o XSD 1.02 já estava em mãos (T-002), e o grupo IBS/CBS
mudou de forma entre 1.01 e 1.02 (`dest`, `indDest` e `finNFSe` subiram para `infDPS`; imóvel e
condomínios foram redesenhados). Por isso a forma canônica da árvore é **a do 1.02 desde esta
tarefa**, e não só a partir da T-028. Consequências: `LeiauteV102` (sem ajustes) nasce aqui; na
T-028 resta dar ao `LeiauteV101` os ajustes 1.02 → 1.01 e fechar os pontos da NT 009. Cada
caminho aparece uma vez, em constante, e os testes afirmam o **XML resultante** além do caminho.
O `campo()` aceita o caminho que existir em qualquer leiaute conhecido (1.01 ou 1.02); o que o
leiaute de destino não tem falha na serialização com `CampoNaoSuportadoNoLeiaute`.

**Aceite**

- Cada fluente tem teste afirmando os caminhos que grava.
- Teste de propriedade: toda folha dos metadados do leiaute mais novo é aceita por `campo()`.
- Enums batem com o XSD.

---

## T-026: Fixtures de DPS

**Ler:** SPEC-05 (lista de fixtures).

**Entregas:** as 14 fixtures em `tests/Fixtures/dps/`, montadas com a API fluente; teste FF-03
parametrizado fixtures × leiautes.

**Aceite:** FF-03 verde. Fixture não suportada no 1.01 falha com `CampoNaoSuportadoNoLeiaute`
e isso está afirmado no teste.

---

## T-023: Leitura de NFS-e e fixtures de XML (FF-05)

**Ler:** SPEC-05 (`Nfse`), SPEC-04 (leitura), ADR-0006.

**Entregas**

- `Nfse` (domínio) e `Leiaute::lerNfse()`.
- Detecção de leiaute pelo conteúdo.
- `tests/Fixtures/xml/1.01/nfse-*.xml`. Origem: XMLs sintéticos que validem em `NFSe_v1.01.xsd`
  (gerados a partir das fixtures de DPS com valores "calculados" inventados). XML real só se o
  Anderson fornecer e depois de anonimizar CNPJ, CPF, nomes, endereços, e-mails.

**Aceite:** FF-05 verde; `Nfse::dps` re-serializada valida no XSD; `xml` é devolvido byte a byte.

---

## T-022: Resolvedor de leiaute (FF-12)

**Ler:** SPEC-04 (resolvedor), SPEC-02 (`leiautes`).

**Entregas:** `ResolvedorDeLeiaute`; teste FF-12 sobre a configuração padrão.

**Aceite:** datas de borda (véspera, dia, dia seguinte de cada troca); leiaute não instalado gera
erro pedindo atualização; FF-12 verde.

---

## T-027: Catálogos de domínio

**Ler:** SPEC-14.

**Entregas:** `tools/importar-catalogos`; arquivos em `resources/catalogos/`; classe `Catalogo`.

**Aceite:** critérios da SPEC-14. Cabeçalho de cada arquivo declara fonte e versão.

---

## T-028: Leiaute 1.02 (NT 009)

**Bloqueada por:** T-002 (XSD 1.02).

**Ler:** NT 009 v1.02 inteira (itens 2.1 a 2.20) e o Anexo VI; `inventario-api.md` seções 8 e 9.

**Entregas**

- `resources/xsd/1.02-<data>/`, metadados gerados, `LeiauteV102`.
- A forma canônica da árvore passa a ser a do 1.02; `LeiauteV101` ganha os ajustes de conversão
  (posição de `finNFSe`, `CST`, `cClassTrib`; `vAjusteBC`; destinatário na raiz; o que mais o
  diff dos metadados mostrar). **Gerar o diff dos metadados 1.01 × 1.02 e anexar ao PR**: ele é a
  lista de trabalho.
- `Leiaute::lerChave()` com a formação nova (série da DPS, código aleatório de 4 alfanumérico).
- Grupo `emitRepres` na leitura da NFS-e.
- Vigências em `config/nfse.php` para a geração `v2`; bases v2 confirmadas.
- Fixtures de XML 1.02.

**Aceite:** FF-03, FF-05, FF-06, FF-12 verdes com os dois leiautes; as 14 fixtures de DPS
validam no 1.02; a mesma `Dps` simples gera XML válido nos dois leiautes sem mudança no código
de quem usa.
