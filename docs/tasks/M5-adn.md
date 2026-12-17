# M5: ADN

## T-050: Cliente ADN Contribuintes

**Ler:** SPEC-08 (`ClienteAdnContribuintes`), `referencia/openapi/adn-contribuintes.json`,
A-31 a A-33.

**Entregas**

- `Infra\Adn\ClienteAdnContribuintes`: `distribuicao`, `documentosDaNota`.
- `LoteDistribuido`, `DocumentoDistribuido`, enums de status e tipo de documento.
- Mapeamento PascalCase → domínio; `ArquivoXml` descompactado sob demanda.
- Fixtures JSON: documentos localizados, nenhum documento, rejeição com erros, rejeição vazia,
  404 `E2241`.

**Aceite:** critérios de cliente da SPEC-08; `cnpjConsulta` sempre presente na URL; raiz
diferente falha localmente; chamadas passam pelo limitador do host ADN.

---

## T-051: Sincronização por NSU e cursor

**Ler:** SPEC-08 (cursor, `SincronizarDfe`, API de uso).

**Entregas**

- Contrato `CursorNsu`; drivers `memoria` e `cache` (o de banco vem na T-062).
- `Aplicacao\SincronizarDfe` com trava, limite de lotes e classificação do papel
  (emitida, recebida como tomador, recebida como intermediário).
- Eventos de domínio `NfseRecebida`, `EventoRecebido`.
- Iterável preguiçoso `lotes()` e `cadaDocumento()`.

**Aceite:** critérios de sincronização da SPEC-08. Documento com XML ilegível não derruba o
lote: é entregue com `erroDeLeitura` e o cursor avança (registrar em log), para um documento
malformado não travar a fila para sempre.

---

## T-052: Cliente ADN Parâmetros Municipais

**Ler:** SPEC-09, `referencia/openapi/adn-parametrizacao.json`, A-40, A-41.

**Entregas**

- `Infra\Adn\ClienteAdnParametrizacao` com as seis consultas.
- Tipos de resposta, enum de três estados para sim/não, `CodigoServico`.
- Cache opcional.
- Fixtures JSON por rota (200, 404, 400).

**Aceite:** critérios da SPEC-09.
