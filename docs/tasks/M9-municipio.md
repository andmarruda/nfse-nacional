# M9: Módulo Município (pós-1.0)

Todas as tarefas deste marco dependem de acesso que o contribuinte comum não tem (e-CNPJ de
município autorizado pelo Comitê Gestor). Sem esse acesso, é possível implementar contra XSD e
Swagger, mas o módulo sai marcado como **não exercitado em ambiente real**.

## T-090: Swaggers, manuais e reescrita da SPEC-13

**Entregas**

- Swaggers de ADN Municípios, CNC Município e CNC Consulta em `docs/referencia/openapi/`.
- Leitura dos manuais de municípios (ADN, CNC, Emissor Público) e dos Anexos III, IV e V.
- SPEC-13 reescrita com contratos exatos; inventário atualizado (R-51, R-52, R-54).
- Operações de município no catálogo, como `planejada`, com path e método reais.

**Aceite:** FF-01 passa com os novos Swaggers.

---

## T-091: Compartilhamento e distribuição municipal

**Cobre:** R-50, R-51, R-52.

**Entregas:** `Municipio\ClienteAdnRecepcao` (`compartilhar`, com resultado por documento e
sucesso parcial); `Municipio\ClienteAdnMunicipios` (distribuição, reaproveitando
`SincronizarDfe` com outro cliente e outro cursor); fachada `NfseMunicipio`.

**Aceite:** fixtures por status; lote com sucesso parcial devolve o estado de cada documento.

---

## T-092: CNC

**Cobre:** R-53, R-54.

**Entregas:** `resources/xsd/<pacote>/CNC_v1.00.xsd` nos metadados; modelo `CadastroCnc`;
serialização, assinatura e envio; consultas do CNC conforme os Swaggers da T-090.

**Aceite:** XML valida no XSD do CNC; mapeamento de `StatusProcessamento`.

---

## T-093: Manutenção de parâmetros

**Cobre:** R-36, R-37, R-38.

**Entregas:** leiaute do arquivo PARAM (descobrir na T-090 onde está especificado); três
operações de envio.

**Aceite:** fixtures por operação; operações `ativa` no catálogo.

---

## T-094: Eventos de ofício e análise fiscal

**Cobre:** E-04, E-05, E-13, E-14, E-15, E-16.

**Entregas:** classes de pedido com `CPFAgTrib` e campos próprios; atalhos em
`NfseMunicipio::eventos($chave)`.

**Aceite:** todos validam no XSD (FF-03); FF-04 continua verde; `CalculadoraDeSituacao` já trata
esses eventos (conferir com testes de ida-e-volta).
