# SPEC-11: Integração com Laravel

Cobre a camada `src/Laravel` e `src/Infra/Persistencia`. ADR-0001, ADR-0007, ADR-0008; FF-07, FF-11.

## Compatibilidade

PHP `^8.2`. Laravel: as versões maiores com suporte na data da T-001 (conferir no site do Laravel
e no Packagist; em 12/2026 a expectativa é 11, 12 e 13). Extensões: `openssl`, `dom`, `libxml`,
`zlib`, `bcmath`, `curl`. Testes com Pest + Orchestra Testbench.

## ServiceProvider

- `register()`: liga contratos às implementações conforme a configuração. Tudo `scoped` ou
  construído por contexto, para funcionar em Octane e em filas sem vazar emitente entre
  requisições.
- `boot()`: publica `config`, `migrations`; registra comandos; carrega o módulo `Municipio` só se
  habilitado.
- Descoberta automática do pacote (`extra.laravel`).

## Fachada `Nfse` e `GerenteNfse`

`GerenteNfse` é imutável: `emitente()`, `ambiente()`, `geracao()` devolvem cópia com o contexto
trocado. Métodos de operação delegam a casos de uso. A lista completa está na SPEC-01. O helper
`nfse()` devolve o gerente.

## Persistência (opcional, desligada por padrão)

Ligada por `nfse.persistencia.habilitada`. Migrations publicáveis:

| Tabela | Conteúdo |
|---|---|
| `nfse_emitentes` | Só com driver `eloquent`: identificação, PFX cifrado, senha cifrada, padrões |
| `nfse_sequencias` | (emitente, ambiente, série) → último número |
| `nfse_notas` | chave, emitente, papel (emitida/recebida), ambiente, id_dps, série, número, nNFSe, competência, valor, situação, XML, tomador, datas |
| `nfse_tentativas` | id_dps, estado (`enviando`, `autorizada`, `rejeitada`, `incerta`), apontamentos, XML da DPS |
| `nfse_eventos` | chave, tipo, sequencial, autor, XML, data |
| `nfse_cursores` | (emitente, ambiente) → NSU |

- Prefixo de tabela e conexão configuráveis. Modelos podem ser trocados por configuração.
- XML em coluna de texto longo; opção de guardar em disco (`Storage`) e manter só o caminho.
- Chave como `string(50)`; nunca coluna numérica.
- Trait `TemNotasFiscais` para o modelo do usuário (relacionamento polimórfico opcional:
  `Nfse::emitir($dps, referente: $pedido)`).

## Jobs

`EmitirNfseJob` (único por Id de DPS), `SincronizarDfeJob`, `ReconciliarEmissoesJob`,
`RegistrarEventoJob`. Todos carregam identificador do emitente, nunca o certificado. `tries` e
`backoff` respeitam a classe do erro: `RejeicaoFiscal` não repete; `LimiteDeRequisicoes` e
`FalhaDeTransporte` repetem.

## Comandos

| Comando | Para quê |
|---|---|
| `nfse:instalar` | Publica config e, se quiser, migrations |
| `nfse:diagnostico` | Lê o certificado, mostra titular e validade, testa mTLS em cada sistema com uma chamada inofensiva (`HEAD /dps/{id}` de Id inexistente; convênio do município), mostra leiaute vigente |
| `nfse:sincronizar` | SPEC-08 |
| `nfse:reconciliar` | ADR-0007 |
| `nfse:consultar {chave}` | Mostra dados e situação |
| `nfse:leiaute` | Tabela de vigência por ambiente e geração, e pacotes XSD instalados |
| `nfse:certificados` | Lista emitentes e vencimentos; `--avisar-dias=30` para agendar alerta |

## Eventos

Lista na SPEC-01. Eventos carregam objetos de domínio e o identificador do emitente. São
disparados pela camada Laravel a partir de um contrato `Despachante` do domínio, para os casos de
uso não conhecerem `Illuminate`.

## `Nfse::fake()`

Troca o `Transporte` por um falso em memória que:

- responde sucesso plausível por padrão (gera NFS-e sintética válida a partir da DPS enviada,
  com chave bem formada);
- aceita roteiro: `rejeitarEmissao('E0625')`, `falharTransporte()`, `responderCom(Operacao, ...)`,
  `distribuir([...documentos])`;
- registra o que foi enviado para as asserções: `assertEmitida`, `assertNaoEmitida`,
  `assertCancelada`, `assertEventoRegistrado`, `assertNadaEnviado`, `assertEnviado(Operacao)`.

Todo o resto do pipeline roda de verdade (serialização, XSD, assinatura com certificado de teste
embutido), então o teste do usuário pega DPS inválida.

## Critérios de aceite

- FF-07, FF-11.
- Teste em Testbench: instalar, configurar por `.env`, emitir com `fake()`.
- Teste de isolamento: duas emissões em sequência com emitentes diferentes não compartilham
  certificado nem cliente HTTP.
- Migrations rodam em SQLite, MySQL e PostgreSQL no CI.
- `nfse:diagnostico` com certificado expirado sai com código ≠ 0 e mensagem clara.
