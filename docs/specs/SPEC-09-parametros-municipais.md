# SPEC-09: ADN Parâmetros Municipais

Cobre: R-30 a R-35 (consultas). R-36 a R-38 ficam na SPEC-13. Armadilhas A-40 a A-42.

## `ClienteAdnParametrizacao`

| Método | Operação | Devolve |
|---|---|---|
| `convenio(CodigoMunicipio)` | R-30 | `Convenio` |
| `aliquota(CodigoMunicipio, CodigoServico, Competencia)` | R-31 | `Aliquotas` |
| `historicoDeAliquotas(CodigoMunicipio, CodigoServico)` | R-32 | `Aliquotas` |
| `regimesEspeciais(CodigoMunicipio, CodigoServico, Competencia)` | R-33 | `RegimesEspeciais` |
| `retencoes(CodigoMunicipio, Competencia)` | R-34 | `Retencoes` |
| `beneficio(CodigoMunicipio, string $numero, Competencia)` | R-35 | `Beneficio` |

Tipos de resposta espelham os schemas de `adn-parametrizacao.json`:

- `Convenio`: `tipoConvenio`, `aderenteAmbienteNacional`, `aderenteEmissorNacional`,
  `situacaoEmissaoPadraoContribuintesRFB`, `aderenteMAN`, `permiteAproveitamentoDeCreditos`.
  Os campos sim/não têm três estados (1, 0, −1 = não informado): usar enum, não `bool`.
  Atenção: o JSON oficial traz os nomes `tipoConvenioDeserializationSetter` e
  `permiteAproveitametoDeCreditos` (com erro de grafia). Mapear os dois, aceitando a grafia
  corrigida se um dia aparecer.
- `Aliquotas`: mapa por código de serviço → lista `{incidencia, aliquota, inicio, fim}`.
- `Retencoes`: `artigoSexto {habilitado, historico[]}`, `retencoesMunicipais[]`.
- `Beneficio`: código, descrição, vigência, tipo, redução de base, alíquota diferenciada,
  serviços, contribuintes.
- Todos carregam `mensagem` e `bruto` (o JSON original), porque parte dos schemas é `object`
  livre.

`CodigoServico`: 9 dígitos = `cTribNac` (6) + desdobro nacional/municipal (3). Oferecer
`CodigoServico::de('010401', '001')`. `[VERIFICAR]` formato de `competencia` no path (data
completa ou ano-mês).

## Comportamento

- 404 → resultado com `encontrado = false`, sem exceção.
- 400 nas rotas com código de serviço → `ParametroIndisponivel` (A-41): exceção própria, para o
  usuário decidir ignorar.
- Cache opcional (`nfse.parametros.cache_ttl`), por município + operação + argumentos. São dados
  que mudam pouco e o ADN limita taxa.
- `Convenio::podeEmitirPeloEmissorNacional()` documenta em PHPDoc que é **indicativo** (A-40) e o
  pacote nunca o usa para bloquear emissão.

## Critérios de aceite

- Fixtures JSON de cada rota (sucesso, 404, 400) e testes de mapeamento, inclusive os três
  estados de sim/não.
- Teste de cache: segunda chamada igual não vai ao transporte.
- FF-01 cobre R-30 a R-35.
