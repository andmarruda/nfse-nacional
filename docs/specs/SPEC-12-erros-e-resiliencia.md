# SPEC-12: Erros, resiliência e observabilidade

Transversal. Armadilhas A-04, A-10, A-16, A-42, A-51, A-52.

## Hierarquia

```
NfseException (abstrata; toda exceção do pacote)
├── ErroDeConfiguracao          configuração ausente ou incoerente
│   └── EndpointIndisponivel
├── ErroDeValidacao             detectado localmente; NADA foi enviado
│   ├── CampoDesconhecido
│   ├── CampoNaoSuportadoNoLeiaute
│   └── XmlForaDoSchema
├── CertificadoInvalido         expirado, senha errada, formato, sem uso de cliente
├── RejeicaoFiscal              o fisco recusou o documento; corrigir e reenviar
├── AcessoNegado                401/403: certificado sem permissão sobre o recurso
├── RequisicaoInvalida          400 numa consulta: o pedido está errado; corrigir (não é rejeição fiscal)
├── NaoEncontrado               404 onde não cabe devolver vazio
├── LimiteDeRequisicoes         429; traz retryAfter quando houver
├── FalhaDeTransporte           rede, timeout, 5xx; traz seguroRepetir: bool
└── RespostaInesperada          corpo que não bate com o contrato
```

Interfaces marcadoras: `PodeRepetir` (em `LimiteDeRequisicoes` e `FalhaDeTransporte` quando
seguro) e `NadaFoiEnviado` (em toda `ErroDeValidacao`, `ErroDeConfiguracao`,
`CertificadoInvalido`). O usuário decide com `instanceof`, sem conhecer códigos.

## `RejeicaoFiscal`

- `apontamentos(): Apontamento[]`, cada um com `codigo` (`E0625`), `descricao`, `complemento`.
- `tem('E0625')`, `codigos()`.
- `getMessage()` junta todos os apontamentos. A Sefin devolve todos de uma vez.
- `dica(): ?string`: orientação curta do pacote para códigos conhecidos, vinda de
  `resources/catalogos/rejeicoes.php` (C-04). Começa com os códigos de `armadilhas.md` e cresce.
  Código sem dica devolve `null`; nunca inventar explicação.

## Regras de repetição

| Situação | Repetição automática |
|---|---|
| GET/HEAD com erro de conexão ou 502/503/504 | Sim, até `nfse.http.tentativas`, com espera crescente |
| 429 | Não dentro da requisição. O limitador previne; o job repete depois |
| `POST /nfse` | Nunca automática. Reconciliação pelo Id da DPS (ADR-0007) |
| `POST …/eventos` | Nunca automática. Em falha de transporte, consultar o evento (R-06) antes de reenviar |
| 400/422 | Nunca |

## Observabilidade

- Evento `RequisicaoEnviada` (SPEC-03) é o único ponto de instrumentação. Um ouvinte opcional do
  pacote grava em canal de log configurável (`nfse.log.canal`).
- Id de correlação por operação, presente no log e em toda exceção (`contexto()`).
- Toda exceção guarda, quando existir, status HTTP e corpo bruto **truncado e sem segredos**.
- Nunca logar: PFX, PEM, senha. XML de documentos só com `nfse.log.documentos = true` (contêm
  dados pessoais de tomadores: CPF, endereço, e-mail).

## Critérios de aceite

- Teste por classe de exceção: qual condição a produz.
- Teste: `RejeicaoFiscal` com três apontamentos expõe os três.
- Teste da tabela de repetição, com transporte falso contando chamadas.
- FF-09.
