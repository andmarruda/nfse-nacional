# SPEC-07: Eventos

Cobre: R-05 a R-08, E-01 a E-18; A-50 a A-53; ADR-0006; FF-04.

## Modelo

- `TipoEvento` (enum): um caso por código do XSD (16) mais os dois só de distribuição
  (`InclusaoNfseDan`, `TributosNfseRecolhidos`). Cada caso informa: código (`e101101`), código
  numérico (`101101`), descrição oficial (`xDesc`), nome no ADN (`CANCELAMENTO`), quem pode
  registrar (emitente, prestador, tomador, intermediário, município, sistema), se admite mais de
  um por nota.
- `PedidoEvento` (abstrato) e uma classe por tipo registrável, com os campos próprios do
  inventário: `PedidoCancelamento`, `PedidoAnaliseFiscalCancelamento`, `PedidoConfirmacao`
  (prestador, tomador, intermediário), `PedidoRejeicao` (idem). Os de município ficam no módulo
  `Municipio` (SPEC-13).
- `Evento`: lido do XML devolvido. Expõe tipo, chave, sequencial, autor, data, motivo, `xml`.
- Enums de motivo com os códigos oficiais: `MotivoCancelamento` (1, 2, 9),
  `MotivoSubstituicao` (01 a 05, 99), `MotivoRejeicao` (1 a 5, 9).

Campos comuns do pedido (`infPedReg`): `tpAmb`, `verAplic`, `dhEvento`, autor (`CNPJAutor` ou
`CPFAutor`), `chNFSe`, número do pedido, e o grupo do evento. Autor padrão = titular do
certificado (A-53).

Regras locais: `xMotivo` obrigatório onde o XSD exige, com tamanho mínimo e máximo do tipo
`TSMotivo` (ler do metadado). Motivo "outros" exige descrição.

## `ClienteSefin` (eventos)

| Método | Operação |
|---|---|
| `registrarEvento(ChaveAcesso, string $pedidoAssinado)` | R-05 → `xmlEvento` |
| `consultarEvento(ChaveAcesso, TipoEvento, int $sequencial = 1)` | R-06 |
| `listarEventos(ChaveAcesso, ?TipoEvento)` | R-07, R-08 `[VERIFICAR]` existência das rotas |

Status: 201 sucesso; 400 `RejeicaoFiscal`; 401 `AcessoNegado`; 404 em consulta = não encontrado
(coleção vazia ou `null`, sem exceção); 422 `RejeicaoFiscal`.

Se R-07 e R-08 não existirem na API real, `Nfse::eventos()` usa só o ADN (R-21) e o catálogo
marca as duas como "documentada, inexistente".

## Casos de uso

- `RegistrarEvento`: resolve leiaute → serializa pedido → XSD → assina `infPedReg` → envia →
  lê `Evento` → persiste → dispara `EventoRegistrado` e o específico (`NfseCancelada`).
- Antes de cancelar, se o XML da nota estiver disponível localmente e `ambGer` indicar sistema
  municipal, falhar localmente com orientação (A-50).
- `Nfse::cancelar()`, `::solicitarAnaliseDeCancelamento()`, `::manifestar()->…` são atalhos.

## Situação (ADR-0006)

`CalculadoraDeSituacao::calcular(Evento[]): Situacao`

| Eventos presentes | Situação |
|---|---|
| nenhum relevante | `Valida` |
| e101101, e105104 ou e305101 | `Cancelada` |
| e105102 | `Substituida` |
| e101103 sem e105104 nem e105105 posterior | `CancelamentoEmAnalise` |
| e101103 seguido de e105105 | `Valida` |
| e305102 sem e305103 que o referencie | `Bloqueada` |

Manifestações não mudam a situação; ficam disponíveis em `Nfse::manifestacoes($chave)`.

## Critérios de aceite

- FF-04 passa.
- Para cada tipo registrável pelo contribuinte: fixture de pedido que valida no XSD (FF-03) e
  teste de ida-e-volta.
- Leitura de XML de evento para os 18 tipos (fixtures reais anonimizadas quando houver;
  sintéticas válidas no XSD caso contrário).
- Tabela de testes da `CalculadoraDeSituacao` com todas as linhas acima e ordens diferentes.
- Teste: cancelar nota com `ambGer` municipal falha antes de enviar.
