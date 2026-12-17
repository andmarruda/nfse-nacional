# M4: Eventos

## T-040: Tipos de evento, pedidos e motivos (FF-04)

**Ler:** SPEC-07 (modelo), `inventario-api.md` seção 7, Anexo II (abas de leiaute e RN) se
disponível.

**Entregas**

- `TipoEvento` com os 18 casos e os metadados da SPEC-07.
- Enums `MotivoCancelamento`, `MotivoSubstituicao`, `MotivoRejeicao`,
  `MotivoAnaliseFiscal`.
- Classes de pedido do contribuinte: cancelamento, análise fiscal, confirmação e rejeição
  (prestador, tomador, intermediário).
- `tests/Fitness/EventosDoXsdTest.php` (FF-04): extrai os `eNNNNNN` de `tiposEventos` dos
  metadados de cada leiaute e compara com `TipoEvento`.

**Aceite:** FF-04 verde; regras locais de `xMotivo` (tamanhos lidos dos metadados, não fixos no
código); motivo "outros" sem descrição falha localmente.

---

## T-041: Serialização e leitura de eventos

**Ler:** SPEC-07, SPEC-04.

**Entregas**

- `Leiaute::serializarPedidoEvento()` e `lerEvento()` no leiaute 1.01 (e no 1.02 quando existir),
  usando os metadados de `pedRegEvento` e `evento`.
- `Evento` (domínio).
- Montagem do `Id` do pedido (`PRE…`) conforme o inventário.
- Fixtures: um pedido por tipo registrável; um XML de evento por tipo (18), sintético e válido
  no XSD quando não houver real.

**Aceite:** todos os pedidos validam no XSD (entram na FF-03); os 18 eventos são lidos; tipo
desconhecido num XML futuro vira `Evento` com `tipo = null` e `codigoBruto` preenchido, sem
exceção (a distribuição não pode travar por evento novo).

---

## T-042: Registro e consulta de eventos na Sefin

**Ler:** SPEC-07 (`ClienteSefin`, casos de uso), SPEC-12 (repetição de `POST` de evento).

**Entregas**

- `ClienteSefin::registrarEvento`, `consultarEvento`, `listarEventos`.
- `Aplicacao\RegistrarEvento`, com a checagem de `ambGer` (A-50).
- Em falha de transporte: consultar R-06 antes de considerar falha.
- Eventos de domínio `EventoRegistrado`, `NfseCancelada`.
- Fixtures JSON por status.

**Aceite**

- Um teste por operação × status; 404 em consulta devolve vazio.
- Falha de transporte seguida de evento encontrado = sucesso, sem segundo `POST`.
- Se a T-003 mostrar que R-07/R-08 não existem: marcar no catálogo, `listarEventos` passa a
  delegar ao ADN (depende da T-050; até lá, lança `EndpointIndisponivel` com explicação).

---

## T-043: Calculadora de situação

**Ler:** ADR-0006, SPEC-07 (tabela de situação).

**Entregas:** `Situacao` (enum), `CalculadoraDeSituacao`, função pura.

**Aceite:** tabela de testes com todas as linhas da spec, eventos fora de ordem, eventos
duplicados e eventos de tipo desconhecido (ignorados).

---

## T-044: Substituição

**Ler:** SPEC-06 (`SubstituirNfse`), R-10.

**Entregas:** `Aplicacao\SubstituirNfse`; evento `NfseSubstituida`.

**Aceite:** a DPS enviada contém o grupo `subst` com chave, motivo e descrição; fixture 13 da
SPEC-05 cobre o XML; motivo `Outros` sem descrição falha localmente (conferir no XSD se
`xMotivo` é mesmo opcional nos demais).
