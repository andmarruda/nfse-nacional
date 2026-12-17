# SPEC-08: ADN Contribuintes, distribuição de documentos

Cobre: R-20, R-21; A-04, A-31 a A-33.

## `ClienteAdnContribuintes`

| Método | Operação | Devolve |
|---|---|---|
| `distribuicao(Nsu $apos, ?Cnpj $consulta = null, bool $lote = true)` | R-20 | `LoteDistribuido` |
| `documentosDaNota(ChaveAcesso)` | R-21 | `LoteDistribuido` |

`LoteDistribuido`: `status` (enum dos três valores), `documentos[]`, `alertas[]`, `erros[]`,
`ultimoNsu()`, `temMais()`.

`DocumentoDistribuido`: `nsu`, `chave`, `tipo` (`Nfse`, `Evento`, `Dps`, `PedidoRegistroEvento`,
`Cnc`), `tipoEvento?`, `xml` (já descompactado), `geradoEm`, e métodos `comoNfse()` e
`comoEvento()` que leem com o leiaute detectado.

Detalhes de contrato:

- JSON em PascalCase; `TipoAmbiente` em texto; corpo pode vir como `text/plain`.
- `cnpjConsulta` é **sempre enviado**; o padrão é o CNPJ do certificado (A-33). Outro CNPJ precisa
  ter a mesma raiz, checado localmente.
- 404 com `NENHUM_DOCUMENTO_LOCALIZADO` = fim da fila, não é erro.
- 404 com `E2241` em `documentosDaNota` = nota ainda não chegou ao ADN → `LoteDistribuido` vazio
  com marca `aindaNaoDisponivel` (A-32).
- `REJEICAO` com `Erros` → `RejeicaoFiscal`; `REJEICAO` sem erros → exceção com dica sobre
  `cnpjConsulta`.
- Passa pelo limitador de taxa do host ADN (A-04).
- `[VERIFICAR]` semântica exata do parâmetro `lote` e se o NSU informado é inclusivo ou exclusivo.

## Cursor

Contrato `CursorNsu`: `ler(Emitente, Ambiente): Nsu` e `gravar(Emitente, Ambiente, Nsu): void`.
Drivers: `banco` (tabela `nfse_cursores`), `cache`, `memoria` (testes).

## Caso de uso `SincronizarDfe`

```
nsu = cursor.ler()
repete:
    lote = cliente.distribuicao(nsu)
    para cada documento, em ordem:
        entrega ao consumidor (callback, evento Laravel ou persistência)
        nsu = documento.nsu
    cursor.gravar(nsu)              # depois de cada lote entregue por inteiro
enquanto lote.temMais() e não atingiu o limite de lotes da execução
```

- Entrega **ao menos uma vez**: se o consumidor falhar no meio, o lote é reprocessado. A
  persistência padrão é idempotente por (emitente, NSU).
- Trava por emitente + ambiente (`Cache::lock`) para duas execuções não andarem juntas.
- Limite de lotes por execução, configurável, para caber num job.
- Classifica cada NFS-e como emitida, recebida como tomador ou recebida como intermediário,
  comparando o CNPJ do emitente com os papéis no XML.
- Eventos Laravel: `NfseRecebida` (com o papel), `EventoRecebido`.
- Com persistência: grava nota e evento, e recalcula a situação (ADR-0006).

## API de uso

```php
Nfse::distribuicao()->cadaDocumento(fn (DocumentoDistribuido $d) => ...);
Nfse::distribuicao()->aPartirDe(0)->semSalvarCursor()->lotes();   // iterável preguiçoso
Nfse::documentos($chave);                                         // R-21
```

Comando `nfse:sincronizar {--emitente=} {--todos} {--lotes=}` e job `SincronizarDfeJob`.

## Critérios de aceite

- Testes de cliente com fixtures dos três status e dos dois 404.
- Teste de sincronização: três lotes simulados, cursor avança lote a lote; falha no segundo lote
  não perde nem pula documento ao reexecutar.
- Teste: duas execuções simultâneas, só uma roda.
- Teste: `cnpjConsulta` de raiz diferente falha localmente.
- FF-01 cobre R-20 e R-21.
