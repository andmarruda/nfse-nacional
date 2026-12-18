# Inventário de recursos do Sistema Nacional NFS-e

Este é o escopo de "100% dos recursos". Cada linha tem um ID (`R-xx`) que as specs e tarefas
citam. A coluna **Fase** diz em que marco o recurso entra (ver `docs/tasks/README.md`).

Marcas de confiança: ver `fontes.md`.

## 1. Padrões técnicos comuns `[OFICIAL]`

- REST sobre TLS com **autenticação mútua** (certificado ICP-Brasil A1 ou A3, com "Autenticação
  do Cliente"). Sefin aceita certificado de CNPJ ou CPF; ADN e CNC, de CNPJ.
- Mensagens em JSON. Documentos fiscais em XML 1.0, UTF-8, assinados com XMLDSIG.
- Documento XML trafega **compactado com GZip e codificado em Base64** dentro do JSON.
- Emissão e eventos são **síncronos**: não há lote nem recibo.
- Não existe consulta por período. Descoberta de notas é pela distribuição por NSU.

## 2. Ambientes e bases

| Sistema | Produção restrita (testes) | Produção |
|---|---|---|
| Sefin Nacional v1 (leiaute 1.01) | `https://sefin.producaorestrita.nfse.gov.br/SefinNacional` | `https://sefin.nfse.gov.br/SefinNacional` |
| Sefin Nacional v2 (leiaute 1.02) | `[VERIFICAR]` | docs em `https://sefin.nfse.gov.br/v2/docs/index`; base presumida `…/v2` `[VERIFICAR]` |
| ADN Contribuintes | `https://adn.producaorestrita.nfse.gov.br/contribuintes` | `https://adn.nfse.gov.br/contribuintes` |
| ADN Parâmetros Municipais | `https://adn.producaorestrita.nfse.gov.br/parametrizacao` | `https://adn.nfse.gov.br/parametrizacao` |
| ADN DANFSe (suspensa) | `https://adn.producaorestrita.nfse.gov.br/danfse` | `https://adn.nfse.gov.br/danfse` |
| ADN Recepção | `https://adn.producaorestrita.nfse.gov.br/adn` `[VERIFICAR]` | `https://adn.nfse.gov.br/adn` `[VERIFICAR]` |
| ADN Municípios | `https://adn.producaorestrita.nfse.gov.br/municipios` | `https://adn.nfse.gov.br/municipios` |
| ADN v2 (compartilhamento 1.02) | `[VERIFICAR]` | docs em `https://adn.nfse.gov.br/v2/docs/index.html` |
| CNC | `https://adn.producaorestrita.nfse.gov.br/cnc` | `https://adn.nfse.gov.br/cnc` |
| CNC Município / CNC Consulta | `…/cnc/municipio`, `…/cnc/consulta` | idem em `adn.nfse.gov.br` |

Pontos a resolver na T-002:

- `[VERIFICAR]` A base da Sefin em produção restrita: o próprio Swagger declara
  `host: sefin.producaorestrita.nfse.gov.br` e `basePath: /SefinNacional` (adotado acima), mas a
  página oficial de Swaggers linka a documentação em `/API/SefinNacional/docs/index`.
- As bases do ADN vêm do campo `servers` dos Swaggers (`/cnc`, `/parametrizacao`) ou do caminho
  dos recursos estáticos (`/contribuintes`, `/adn`).
- `[VERIFICAR]` Bases exatas dos endpoints `v2` e se os paths mudam em relação à v1.
- "Produção restrita" é o único ambiente de testes. O campo `tpAmb` chama o valor 2 de
  "Homologação", mas é o mesmo ambiente.

## 3. Sefin Nacional (contribuinte)

Contrato: `docs/referencia/openapi/sefin-nacional.json`. JSON em **camelCase**, `tipoAmbiente`
inteiro (1 ou 2).

| ID | Método e path | O que faz | Request | Sucesso | Fase |
|---|---|---|---|---|---|
| R-01 | `POST /nfse` | Recebe a DPS e gera a NFS-e | `{dpsXmlGZipB64}` | 201 `{idDps, chaveAcesso, nfseXmlGZipB64, alertas[]}` | M3 |
| R-02 | `GET /nfse/{chaveAcesso}` | NFS-e pela chave (50 posições) | | 200 `{chaveAcesso, nfseXmlGZipB64}` | M3 |
| R-03 | `GET /dps/{id}` | Chave da NFS-e a partir do Id da DPS. Só para prestador, tomador ou intermediário da nota | | 200 `{idDps, chaveAcesso}` | M3 |
| R-04 | `HEAD /dps/{id}` | Só informa se a NFS-e existe. Qualquer certificado válido | | 200 ou 404 | M3 |
| R-05 | `POST /nfse/{chaveAcesso}/eventos` | Registra evento | `{pedidoRegistroEventoXmlGZipB64}` | 201 `{eventoXmlGZipB64}` | M4 |
| R-06 | `GET /nfse/{chaveAcesso}/eventos/{tipoEvento}/{numSeqEvento}` | Um evento específico. Se o tipo não repete, sequencial = 1 | | 200 `{eventoXmlGZipB64}` | M4 |
| R-07 | `GET /nfse/{chaveAcesso}/eventos` | Todos os eventos da nota | | | M4 |
| R-08 | `GET /nfse/{chaveAcesso}/eventos/{tipoEvento}` | Eventos de um tipo | | | M4 |
| R-09 | `POST /decisao-judicial/nfse` | Recebe a **NFS-e inteira** montada pelo contribuinte amparado por decisão administrativa ou judicial | `{xmlGZipB64}` | 201 | M8 |
| R-10 | Substituição | Não é rota: é a DPS com o grupo `subst` enviada em R-01. A Sefin gera o evento e105102 na nota original | | | M4 |

- `[VERIFICAR]` R-07 e R-08 estão no manual PDF mas **não** no Swagger capturado. Testar em
  produção restrita. Se não existirem, a listagem de eventos fica só pelo ADN (R-21).
- Erros: 400 `{idDPS?, erros[{codigo, descricao, complemento}]}` na emissão; `{erro{...}}` nas
  demais; 401, 403, 404, 422 e 500 conforme o Swagger.
- `GET /DANFSe` e `GET /ParametrosMunicipais` respondem 501: foram movidos para o ADN.

## 4. ADN Contribuintes

Contrato: `adn-contribuintes.json`. JSON em **PascalCase**, `TipoAmbiente` texto
(`PRODUCAO`/`HOMOLOGACAO`), resposta com `Content-Type: text/plain`.

| ID | Método e path | O que faz | Fase |
|---|---|---|---|
| R-20 | `GET /DFe/{NSU}?cnpjConsulta=&lote=` | Distribuição: documentos em que o CNPJ aparece (prestador, tomador, intermediário), NFS-e e eventos, em ordem de NSU | M5 |
| R-21 | `GET /NFSe/{ChaveAcesso}/Eventos` | Documentos vinculados a uma chave | M5 |

Resposta: `{StatusProcessamento, LoteDFe[{NSU, ChaveAcesso, TipoDocumento, TipoEvento, ArquivoXml, DataHoraGeracao}], Alertas[], Erros[], TipoAmbiente, VersaoAplicativo, DataHoraProcessamento}`.

- `StatusProcessamento`: `REJEICAO`, `NENHUM_DOCUMENTO_LOCALIZADO`, `DOCUMENTOS_LOCALIZADOS`.
- `TipoDocumento`: `NENHUM`, `DPS`, `PEDIDO_REGISTRO_EVENTO`, `NFSE`, `EVENTO`, `CNC`.
- `cnpjConsulta` permite consultar outro CNPJ de **mesma raiz** do certificado (matriz e filiais).
- `[CAMPO]` Lotes de até 50 documentos; `ArquivoXml` em GZip + Base64; R-21 devolve a própria
  NFS-e junto com os eventos.

## 5. ADN Parâmetros Municipais

Contrato: `adn-parametrizacao.json`. JSON em camelCase.

| ID | Método e path | O que faz | Fase |
|---|---|---|---|
| R-30 | `GET /{codigoMunicipio}/convenio` | Parâmetros do convênio do município | M5 |
| R-31 | `GET /{codigoMunicipio}/{codigoServico}/{competencia}/aliquota` | Alíquota do ISSQN do serviço | M5 |
| R-32 | `GET /{codigoMunicipio}/{codigoServico}/historicoaliquotas` | Histórico de alíquotas | M5 |
| R-33 | `GET /{codigoMunicipio}/{codigoServico}/{competencia}/regimes_especiais` | Regimes especiais | M5 |
| R-34 | `GET /{codigoMunicipio}/{competencia}/retencoes` | Retenções do ISSQN | M5 |
| R-35 | `GET /{codigoMunicipio}/{numeroBeneficio}/{competencia}/beneficio` | Benefício municipal | M5 |
| R-36 | `POST /{codigoMunicipio}/beneficiomunicipal/{idManut}` | Manutenção de beneficiários (município) | M9 |
| R-37 | `POST /{codigoMunicipio}/regimes_especiais/{idManut}` | Manutenção de regimes especiais (município) | M9 |
| R-38 | `POST /{codigoMunicipio}/retencoes/{idManut}` | Manutenção de retenções (município) | M9 |

O manual PDF de 2025 descreve estes recursos com outros paths (`/parametros_municipais/...`).
Vale o Swagger. `[CAMPO]` As três rotas com código de serviço responderam 400 para qualquer
código em 2026; o pacote implementa mesmo assim e documenta o comportamento.

## 6. DANFSe

| ID | Recurso | Situação | Fase |
|---|---|---|---|
| R-40 | `GET {adn}/danfse/{chaveAcesso}` (PDF) | `[OFICIAL]` API **suspensa em 03/08/2026** pela NT 008 v1.02 | M7 (adaptador opcional, desligado por padrão) |
| R-41 | Geração local do DANFSe no leiaute da NT 008 v1.02 | Obrigação do sistema emissor | M7 |

## 7. Eventos

Leiaute: `pedRegEvento` (o que se envia) e `evento` (o que volta), tipos em `tiposEventos`. Há 16
tipos no XSD. "Quem registra" indica o módulo do pacote.

| ID | Código | Descrição | Campos próprios | Quem registra | Fase |
|---|---|---|---|---|---|
| E-01 | e101101 | Cancelamento de NFS-e | `cMotivo` (1 erro na emissão, 2 serviço não prestado, 9 outros), `xMotivo` | Emitente | M4 |
| E-02 | e105102 | Cancelamento por substituição | `cMotivo` (01, 02, 03, 04, 05, 99), `xMotivo`, `chSubstituta` | Sefin, ao receber DPS com `subst` | M4 |
| E-03 | e101103 | Solicitação de análise fiscal para cancelamento | `cMotivo` (1, 2, 9), `xMotivo` | Emitente | M4 |
| E-04 | e105104 | Cancelamento deferido por análise fiscal | `CPFAgTrib`, `nProcAdm`, `cMotivo` (1), `xMotivo` | Município | M9 |
| E-05 | e105105 | Cancelamento indeferido por análise fiscal | `CPFAgTrib`, `nProcAdm`, `cMotivo` (1, 2), `xMotivo` | Município | M9 |
| E-06 | e202201 | Manifestação: confirmação do prestador | | Prestador | M4 |
| E-07 | e203202 | Manifestação: confirmação do tomador | | Tomador | M4 |
| E-08 | e204203 | Manifestação: confirmação do intermediário | | Intermediário | M4 |
| E-09 | e205204 | Manifestação: confirmação tácita | | Sistema | M4 (só leitura) |
| E-10 | e202205 | Manifestação: rejeição do prestador | `cMotivo` (1, 2, 3, 4, 5, 9), `xMotivo` | Prestador | M4 |
| E-11 | e203206 | Manifestação: rejeição do tomador | idem | Tomador | M4 |
| E-12 | e204207 | Manifestação: rejeição do intermediário | idem | Intermediário | M4 |
| E-13 | e205208 | Manifestação: anulação da rejeição | `CPFAgTrib`, `idEvManifRej`, `xMotivo` | Município | M9 |
| E-14 | e305101 | Cancelamento por ofício | `CPFAgTrib`, `nProcAdm`, `xProcAdm` | Município | M9 |
| E-15 | e305102 | Bloqueio por ofício | `CPFAgTrib`, `codEvento`, `xMotivo` | Município | M9 |
| E-16 | e305103 | Desbloqueio por ofício | `CPFAgTrib`, `idBloqOfic` | Município | M9 |

O ADN ainda distribui dois tipos que não estão no XSD de pedido: `INCLUSAO_NFSE_DAN` e
`TRIBUTOS_NFSE_RECOLHIDOS` (E-17, E-18). O pacote precisa **ler** os 18; registra os que cabem a
cada papel.

Motivos de rejeição (E-10 a E-12): 1 duplicidade; 2 já emitida pelo tomador; 3 não ocorrência do
fato gerador; 4 erro de responsabilidade tributária; 5 erro de valor, dedução, serviço ou data;
9 outros.

## 8. Identificadores `[OFICIAL]`

| Identificador | Formação | Tamanho |
|---|---|---|
| Id da DPS | `DPS` + cMun(7) + tipo de inscrição(1: 1 = CPF, 2 = CNPJ) + inscrição(14, CPF com zeros à esquerda) + série(5) + nDPS(15) | 45 |
| Chave da NFS-e, leiaute 1.01 | cMun(7) + ambGer(1) + tipo inscrição(1) + inscrição(14) + nNFSe(13) + AnoMes(4) + cód. aleatório(9) + DV(1) | 50 |
| Chave da NFS-e, leiaute 1.02 (NT 009, item 2.17) | cMun(7) + ambGer(1) + tipo inscrição(1) + inscrição(14) + nNFSe(13) + AnoMes(4) + **série da DPS(5)** + cód. aleatório(**4, alfanumérico**) + DV(1) | 50 |
| Id da NFS-e | `NFS` + chave | 53 |
| Id do pedido de evento | `PRE` + chave(50) + tipo do evento(6) (o XSD fixa 56 após `PRE`; a documentação do tipo cita nPedRegEvento, mas padrão e `maxLength` 59 o excluem) | 59 |
| Id do evento | `EVT` + chave(50) + tipo do evento(6) + nPedRegEvento(3) | até 62 |

Consequência para o código: **a chave é texto de 50 caracteres, não número**. A inscrição pode ter
letras (CNPJ alfanumérico, desde 27/07/2026) e o código aleatório também. Série da DPS: 1 a 5
dígitos; nDPS: 1 a 15 dígitos, sem zeros à esquerda no XML e com zeros no Id.

## 9. Leiautes em vigor

| Leiaute | Origem | Onde vale em 17/12/2026 |
|---|---|---|
| 1.01 (NT 004, pacote XSD de 09/02/2026) | `[OFICIAL]` | Endpoints v1 de produção, em paralelo durante a transição |
| 1.02 (NT 009, releases 1 a 3) | `[OFICIAL]` | Endpoints **v2**, em produção desde 08/12/2026; produção restrita desde 07/12/2026 |
| 1.02, release 4 (Simples Nacional) | `[OFICIAL]` cronograma | Previsto para 24/12/2026, sem XSD publicado na data da pesquisa |

- `[OFICIAL]` Os endpoints v1 seguem ativos até data a ser divulgada. A adequação é recomendada
  até 01/01/2027.
- `[CAMPO]` Os pacotes intermediários de produção restrita também se chamavam "v1.01": **o número
  de versão no XML não identifica o leiaute sozinho**. Quem identifica é endpoint + data.
- Estrutura da DPS (1.01 de produção restrita, 20/10/2026): `infDPS` com `tpAmb`, `dhEmi`,
  `verAplic`, `serie`, `nDPS`, `dCompet`, `tpEmit`, `finNFSe`, `cLocEmi`, `subst?`, `prest`,
  `toma?`, `interm?`, `serv`, `valores`, `IBSCBS?`. São 73 tipos complexos no XSD.

## 10. Tabelas de domínio

| ID | Tabela | Fonte | Fase |
|---|---|---|---|
| C-01 | Municípios (IBGE) e países (ISO2) | Anexo A | M2 |
| C-02 | Lista de serviços nacional (`cTribNac`) e NBS | Anexo B | M2 |
| C-03 | Indicadores de operação IBS/CBS (`cIndOp`) | Anexo C / Anexo VII da NT 009 | M2 |
| C-04 | Códigos de rejeição (Exxxx) e regras de negócio | Anexos I e II, abas "RN" | M3 |

## 11. APIs de município (fora do papel de contribuinte)

Exigem e-CNPJ do município e autorização do Comitê Gestor. Entram no M9, como módulo separado.

| ID | Método e path | O que faz |
|---|---|---|
| R-50 | `POST {adn}/DFe` | Município compartilha lote de documentos (`{LoteXmlGZipB64[]}`) |
| R-51 | `GET {adn-municipios}/DFe/{UltimoNSU}` | Até 50 DF-e a partir do último NSU |
| R-52 | `GET {adn-municipios}/DFe/{NSU}` | DF-e de um NSU |
| R-53 | `POST {cnc}/CNC` | Cadastro ou atualização de contribuinte no CNC |
| R-54 | CNC Município e CNC Consulta | `[VERIFICAR]` sem Swagger capturado |
| R-36 a R-38 | PARAM | ver seção 5 |
| E-04, E-05, E-13 a E-16 | Eventos de ofício e análise fiscal | ver seção 7 |

## Achados da T-002 (XSD provisórios, 17/12/2026)

- O pacote de produção restrita de 20/10/2026 difere do 1.01 de produção em `tiposSimples`,
  `tiposComplexos` e `xmldsig`. Os identificadores NFS (`NFS[0-9]{9}[0-9A-Z]{14}[0-9]{27}`) e DPS
  (`DPS[0-9]{7}(1[0-9]{14}|2[0-9A-Z]{14})[0-9]{20}`) e a chave (`[0-9]{6}[0-9A-Z]{14}[0-9]{30}`)
  passam a aceitar CNPJ alfanumérico; no 1.01 de produção eram só dígitos. `[OFICIAL]` (XSD).
- Continuam `[VERIFICAR]` as bases `v2` dos endpoints, o desligamento da v1 e os Swaggers v2: dependem
  de download com certificado (Anderson).

### Respostas da T-002 (fontes: páginas do portal gov.br lidas em 17/12/2026)

- **Bases e docs** `[OFICIAL]` (página "APIs em produção restrita e produção"): Sefin v1.01 produção
  `https://sefin.nfse.gov.br/SefinNacional/docs/index`; **Sefin v2 (1.02)** `https://sefin.nfse.gov.br/v2/docs/index`;
  produção restrita `https://sefin.producaorestrita.nfse.gov.br/API/SefinNacional/docs/index`; ADN v1.01
  `https://adn.nfse.gov.br/docs/index.html`; **ADN v2** `https://adn.nfse.gov.br/v2/docs/index.html`; ADN produção restrita
  `https://adn.producaorestrita.nfse.gov.br/docs/index.html`. Demais APIs (`municipios`, `contribuintes`, `parametrizacao`,
  `cnc`, `cnc/municipio`, `cnc/consulta`) existem sob `adn.nfse.gov.br` e `adn.producaorestrita.nfse.gov.br`, sem v2.
  Só Sefin e ADN têm ambiente 2.
- **Desligamento da v1:** o cronograma da NT 009 (atualizado em 16/12/2026) **não informa data**. Continua em aberto;
  tratar como configuração (ADR-0004), nunca fixo no código.
- **Releases da NT 009:** 1 e 2 sem data geral (Procurações e alternância de perfis em produção desde 31/10/2026); 3 com
  cIndOp em produção restrita desde 27/11/2026 (vigência 01/11/2026) e Emissor Web dos fatos geradores 99.02 a 99.05 previsto
  para 11/12/2026; **4 (Simples Nacional) em desenvolvimento, sem data**. Segundo o título da notícia de 04/12/2026, as releases 1, 2 e 3 da NT 009 entram em produção em 07/12/2026.
- **Identificadores no 1.02** `[OFICIAL]` (XSD): NFS com 53 posições, `NFS[0-9]{9}[0-9A-Z]{14}[0-9]{22}[0-9A-Z]{4}[0-9]`.
- **Swaggers v2:** continuam `[VERIFICAR]`; não há cópia obtenível sem certificado (ver `docs/referencia/openapi/README.md`).
- **Paths v1:** Sefin v1 de produção e de homologação têm os mesmos paths (8 operações) dos snapshots anteriores; os demais
  Swaggers (ADN DANFSe, ADN Município, CNC Consulta, CNC Município, CNC Recepção) agora estão versionados.
