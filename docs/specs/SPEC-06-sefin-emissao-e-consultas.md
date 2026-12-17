# SPEC-06: Sefin Nacional, emissão e consultas

Cobre: R-01, R-02, R-03, R-04, R-09, R-10; A-10, A-34; ADR-0007.

## `ClienteSefin` (infraestrutura)

Um método por operação, recebendo e devolvendo tipos do domínio. Usa `Transporte`, `Codec` e
`ResolvedorDeEndpoint`. Não tem regra de negócio.

| Método | Operação | Devolve |
|---|---|---|
| `emitir(string $dpsAssinada)` | R-01 | `RespostaDeEmissao { idDps, chave, xmlNfse, alertas, ambiente, versaoAplicativo, processadoEm }` |
| `consultarNfse(ChaveAcesso)` | R-02 | `xmlNfse` |
| `consultarDps(IdDps)` | R-03 | `ResultadoConsultaDps { gerada: bool, chave: ?ChaveAcesso }` |
| `existeDps(IdDps)` | R-04 | `bool` |
| `emitirPorDecisaoJudicial(string $nfseAssinada)` | R-09 | `RespostaDeEmissao` |

Mapeamento de status (do Swagger):

| Status | Emissão | Consultas |
|---|---|---|
| 201 / 200 | sucesso | sucesso |
| 400 | `RejeicaoFiscal` com `erros[]` | `RequisicaoInvalida` |
| 401 / 403 | `AcessoNegado` (certificado fora do padrão ou sem permissão sobre a nota) | idem |
| 404 | | `NaoEncontrado`; em `consultarDps` vira `gerada = false`, sem exceção |
| 429 | `LimiteDeRequisicoes` | idem |
| 5xx, rede | `FalhaDeTransporte` | idem |

O corpo de erro pode vir como `erros[]` (emissão) ou `erro{}` (demais): normalizar para lista.

## Caso de uso `EmitirNfse`

Passos em `arquitetura/visao-geral.md`, "Fluxo de uma emissão". Detalhes:

- Entrada: `Dps` + contexto (emitente, ambiente, geração).
- Saída: `Nfse`.
- Com persistência: grava `enviando` antes do `POST`; depois `autorizada` ou `rejeitada` (com os
  apontamentos) ou `incerta` (falha de transporte sem confirmação).
- Reconciliação na falha de transporte: até N consultas `GET /dps/{id}` com espera curta
  (configurável; padrão 2 tentativas, 2 s). Se `gerada` e a chave veio, `consultarNfse` e sucesso.
- Eventos: `NfseEmitida` ou `EmissaoRejeitada`.
- Confere que `idDps` da resposta é o enviado. Divergência lança `RespostaInesperada`.

## Caso de uso `SubstituirNfse` (R-10)

Açúcar sobre `EmitirNfse`: recebe chave original, motivo, descrição e a nova `Dps`; aplica
`substitui()`; emite. Dispara também `NfseSubstituida` com as duas chaves. O evento e105102 é
criado pela Sefin; com persistência, a nota original é marcada como substituída.

## Caso de uso `EmitirPorDecisaoJudicial` (R-09)

O contribuinte monta a **NFS-e inteira** (o que normalmente a Sefin calcula): `nNFSe`, código
aleatório, chave com DV, local de incidência, dados do emitente, valores calculados. Só para quem
tem decisão cadastrada pelo município.

- Construtor `NfseDecisaoJudicial::sobre(Dps)` com os campos adicionais.
- Assina `infNFSe`. `[VERIFICAR]` se a DPS interna também é assinada: ler o "Manual
  Contribuintes, decisão administrativa/judicial".
- Marcado como experimental até validação em ambiente real.

## Consultas

- `ConsultarNfse`: R-02 → lê com o leiaute detectado → `Nfse`. Com persistência, atualiza o XML
  guardado.
- `ConsultarDps`, `ExisteDps`: R-03, R-04.

## Critérios de aceite

- Testes de `ClienteSefin` com respostas gravadas (fixtures JSON de cada status do Swagger).
- Teste de `EmitirNfse` para os quatro desfechos: autorizada; rejeitada; falha de transporte com
  nota gerada (recupera); falha de transporte sem nota (lança, estado `incerta`).
- Teste garantindo que **nenhum caminho de erro altera série ou número**.
- Teste: resposta com `alertas` chega em `$nota->alertas`.
- FF-01 cobre R-01 a R-04 e R-09.
