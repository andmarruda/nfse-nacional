# SPEC-05: DPS, NFS-e e identificadores

Cobre: `inventario-api.md` seções 8 e 9; A-11 a A-14, A-17 a A-20; ADR-0003, ADR-0005; FF-08.

## Identificadores (objetos de valor imutáveis)

| Classe | Regras |
|---|---|
| `ChaveAcesso` | 50 caracteres `[0-9A-Z]`. **Texto, não número.** Lê as duas formações (1.01 e 1.02) e expõe `municipio()`, `ambienteGerador()`, `inscricao()`, `numero()`, `anoMes()`, `serieDps()` (nulo na 1.01), `dv()`. Como as duas formações têm o mesmo tamanho, a distinção exige contexto: `ChaveAcesso::de($texto)` só valida formato; a decomposição fica em `Leiaute::lerChave()` |
| `IdDps` | `DPS` + 42. Construído de (município, inscrição, série, número). `IdDps::de('DPS…')` valida e decompõe |
| `IdNfse`, `IdPedidoEvento`, `IdEvento` | Conforme o inventário |
| `Nsu` | Inteiro ≥ 0 |
| `Cnpj` | 14 posições, **aceita alfanumérico**, valida DV pelo algoritmo novo (valor do caractere = ASCII − 48). `raiz()` devolve as 8 primeiras |
| `Cpf` | 11 dígitos com DV |
| `CodigoMunicipio` | 7 dígitos IBGE |
| `Competencia` | Data (dia) para a DPS; ano-mês para parâmetros municipais |
| `Dinheiro`, `Aliquota` | ADR-0005 |

`[VERIFICAR]` Cálculo do DV da chave da NFS-e (necessário só na decisão judicial, em que o
contribuinte monta a NFS-e). Buscar no manual de integração.

## `Dps`

Objeto de domínio que guarda uma **árvore de valores por caminho**, na forma canônica do leiaute
mais novo (SPEC-04; hoje o 1.02). Os caminhos são relativos a `infDPS`; `paraArvore()` acrescenta o
prefixo e o atributo `versao`. Imutável por fora: cada método fluente devolve nova instância.

### Método genérico

```php
$dps->campo('serv.cServ.cTribNac', '010401');
$dps->campo('IBSCBS.valores.trib.gIBSCBS.CST', '000');
$dps->obter('valores.vServPrest.vServ');
```

Caminho inexistente em todos os leiautes conhecidos lança `CampoDesconhecido`, sugerindo os mais
parecidos. Isso garante 100% dos campos sem um método por campo.

### Métodos fluentes (primeira leva)

Escolhidos por cobrirem a emissão comum. Cada um só chama `campo()` por baixo.

| Grupo | Métodos |
|---|---|
| Identificação | `serie()`, `numero()`, `competencia()`, `emitidaEm()`, `emitidaPor(TipoEmitente)`, `finalidade()` |
| Prestador | `prestador(...)`, `simplesNacional(regimeApuracao?)`, `mei()`, `naoOptanteDoSimples()`, `regimeEspecial(...)`, `contato(fone, email)` |
| Tomador / intermediário | `tomador(cnpj|cpf|nif, nome, email?, fone?, endereco?)`, `tomadorNoExterior(...)`, `semTomador()`, `intermediario(...)` |
| Serviço | `servico(cTribNac, descricao, cTribMun?, nbs?, codigoInterno?)`, `prestadoEm(municipio)`, `prestadoNoExterior(pais)`, `obra(...)`, `evento(...)`, `comercioExterior(...)`, `informacoesComplementares(...)` |
| Valores | `valor()`, `descontoIncondicionado()`, `descontoCondicionado()`, `ajusteDeBase(...)` |
| ISSQN | `issTributavel()`, `issImune(tipo)`, `issExportacao()`, `issNaoIncidente()`, `issRetido(por)`, `aliquota()`, `beneficioMunicipal()`, `exigibilidadeSuspensa(...)` |
| Federais | `pisCofins(...)`, `retencoesFederais(irrf?, csll?, cp?)` |
| Total de tributos | `totalDeTributos(valores|percentuais)`, `semTotalDeTributos()`, `totalDeTributosSimples(percentual)` |
| IBS/CBS | `ibsCbs(Closure)`: construtor próprio para `cIndOp`, `CST`, `cClassTrib`, destinatário, imóvel, bens móveis |
| Substituição | `substitui(ChaveAcesso, MotivoSubstituicao, descricao?)` |

Enums para todo campo com domínio fechado no XSD (`TipoEmitente`, `OpcaoSimplesNacional`,
`RegimeEspecial`, `TributacaoIssqn`, `TipoRetencaoIssqn`, …), com o código oficial como valor.

### Preenchimento automático

Feito no caso de uso de emissão, não dentro do `Dps`, para o objeto continuar puro:

- `tpAmb` do contexto (A-13); `verAplic` do pacote; `tpEmit` = prestador; `cLocEmi` e local de
  prestação = município do emitente; prestador = CNPJ/CPF do certificado + padrões do emitente.
- `dCompet` = hoje em `America/Sao_Paulo` (A-12).
- `dhEmi` = agora − recuo configurado, sem cruzar a meia-noite da competência (A-11).
- Série e número pela `SequenciaDeDps` (ADR-0007) se ausentes.
- `Id` calculado.

### Validação local (mínima, de propósito)

Só o que evita ida inútil ao servidor e é estável:

1. XSD do leiaute (SPEC-04).
2. `tpEmit` = prestador não informa nome, endereço nem NIF do prestador (A-14).
3. Competência ≤ data de emissão.
4. Exatamente uma opção de total de tributos.
5. Valores não negativos.

O resto das regras de negócio pertence à Sefin: o pacote traduz a rejeição (SPEC-12). Replicar as
centenas de regras do Anexo I localmente criaria uma segunda fonte de verdade que envelhece a
cada nota técnica.

## `Nfse`

Lida do XML autorizado. Imutável. Expõe: `chave`, `numero`, `xml` (original, byte a byte),
`dps` (a DPS interna, como `Dps`), `emitente`, `valores` calculados pela Sefin, `localIncidencia`,
`ambienteGerador`, `processadaEm`, `alertas`, e `obter(caminho)` para qualquer campo.

## Fixtures de DPS

`tests/Fixtures/dps/*.php`, cada uma devolvendo um `Dps` nomeado. Conjunto mínimo:

1. Simples Nacional ME/EPP, tomador PJ, sem retenção
2. MEI
3. Não optante, ISS tributável com alíquota
4. ISS retido pelo tomador
5. Tomador pessoa física
6. Tomador no exterior (NIF) e exportação
7. Sem tomador
8. Com intermediário
9. Construção civil (obra)
10. Com descontos e ajuste de base
11. Com IBS/CBS completo
12. Locação de imóvel (IBS/CBS)
13. Substituição
14. CNPJ alfanumérico

## Critérios de aceite

- Tabela de testes para cada identificador: exemplos válidos, inválidos e ida-e-volta.
- `Cnpj` valida os exemplos oficiais de CNPJ alfanumérico.
- Todas as fixtures passam na FF-03.
- FF-08 passa.
- Teste de propriedade: qualquer caminho de folha dos metadados do leiaute mais novo é aceito por
  `campo()` com um valor válido.

## Notas da execução (T-025)

- Forma canônica: 1.02 (ver T-025 em `docs/tasks`). O `Dps` vive em `Andmarruda\NfseNacional\Dps`;
  o catálogo de caminhos conhecidos (`CatalogoDeCaminhos`) é montado dos pacotes 1.01 e 1.02.
- `finNFSe` e `indDest` são obrigatórios no 1.02 (`finNFSe` = 0; `indDest` = 0 quando o destinatário
  é o próprio tomador): o caso de uso de emissão os preenche se ausentes.
- Fluentes de regime (`simplesNacional()`, `mei()`, `naoOptanteDoSimples()`) gravam
  `regEspTrib` = 0 se ainda não houver, porque o XSD exige o campo.
- Validação local, além dos itens acima: A-19 (ME/EPP sem retenção não informa alíquota, E0625).
- `TSIdPedRegEvt` não inclui `nPedRegEvento` no padrão (ver inventário, seção 8).
