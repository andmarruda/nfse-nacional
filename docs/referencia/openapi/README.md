# Snapshots OpenAPI

Contratos publicados pelo governo nos Swaggers da NFS-e Nacional. Servem de **fonte de verdade
para o teste de cobertura** (ver `docs/arquitetura/fitness-functions.md`, FF-01): todo `path` +
método destes arquivos precisa estar mapeado no catálogo de endpoints do pacote ou listado como
excluído com justificativa.

| Arquivo | API | Base (produção) |
|---|---|---|
| `sefin-nacional.json` | Sefin Nacional (emissão, consulta, eventos) | `https://sefin.nfse.gov.br/SefinNacional` |
| `adn-contribuintes.json` | ADN Contribuintes (distribuição) | `https://adn.nfse.gov.br/contribuintes` |
| `adn-parametrizacao.json` | ADN Parâmetros Municipais | `https://adn.nfse.gov.br/parametrizacao` |
| `adn.json` | ADN Recepção (municípios) | `https://adn.nfse.gov.br/adn` |
| `adn-cnc.json` | CNC Recepção (municípios) | `https://adn.nfse.gov.br/cnc` |

## Procedência

Os Swaggers oficiais só abrem com certificado ICP-Brasil. Estes arquivos foram copiados em
17/12/2026 de `rafael-negrao/nfse-nacional-service`, commit `5854102`, pasta `doc/openapi/`, que
os capturou do ambiente oficial. São da geração **v1** das APIs.

```
b77c762d43db44ded0c882b4ad509131bb99c5e12e8e2a4dde4d3e27d3c5a944  adn-cnc.json
fb17a4256e4b96b74544bd0ef88e05660771276bb949ec07d6cc547bcc7c128c  adn-contribuintes.json
fe11afdc72ee27161af5d906206e4f1d422f48e7556525324ca52a72867d3bd5  adn-parametrizacao.json
875ab1a81a1d0c87f95967e6a656cbe87f7863de52f167cd36aa2b840bd3cd07  adn.json
fbbffcf0e101c61d199ac5997f699f081086b214309d2238eceaf4ea5d4ea09c  sefin-nacional.json
```

## Snapshots por ambiente (T-002)

`producao/` e `homologacao/` guardam todos os Swaggers **v1** publicados, um por API (Sefin Nacional,
ADN Recepção, ADN Contribuinte, ADN Município, ADN DANFSe, ADN Parâmetros Municipais, CNC Recepção,
CNC Município e CNC Consulta). Origem provisória: `nfse-nacional/nfse-php`, commit `e6d2439`, pasta
`references/api-specs/`, 17/12/2026. Os cinco arquivos da raiz continuam como primeira captura; o
conjunto de paths do `sefin-nacional.json` é igual ao de `producao/Sefin-Nacional.json`.

```
d413d4772ec00eeb08d8fbe05977af978a750faff0aebb3ae33b157f9450e90f  producao/ADN-Contribuinte.json
41c62d7168e8ed704d24949b36b13abcf11d51e0e038a4ec39fbee3994ac89f7  producao/ADN-DANFSe.json
4a5b3a3ea10aabeade85f26b7bcedfc0c83fdd9eb47be380cd363c2c83304a14  producao/ADN-Municipio.json
025035dac5348fa211781da1f71bd7771391723715186c9ee176c3af0e5e8f71  producao/ADN-Parametros-Municipais.json
95fa31e24fa39fa9b2b788398ce7afc8646b4eb5b13ae4cd176be67cdf9c6e16  producao/ADN-Recepcao.json
6713d97bfd9477db6d9270023bae6e54d7f0fe483162ff5e83989390f3194356  producao/CNC-Consulta.json
39f8f189b1322e7d7f947da4cea8d871fa2010b833d69c40d3ab4271c72f374f  producao/CNC-Municipio.json
e68c0050cd983aef807b43f6172824caaf7f619e656a4c1d99e56f30eabb38b8  producao/CNC-Recepcao.json
19883793a8d5f1e59c4aff52aff41fe484a048a987dbe0993dd4025a38c5b592  producao/Sefin-Nacional.json
fb17a4256e4b96b74544bd0ef88e05660771276bb949ec07d6cc547bcc7c128c  homologacao/ADN-Contribuinte.json
823ca08b0b03f1e47113b1b18d4242336b7e489ec92560e9e23d2f0cbc1507fa  homologacao/ADN-DANFSe.json
cc49a7ee0b62748974c1da49320a26af65acb0786d4b1a2e94de8309daad3cc4  homologacao/ADN-Municipio.json
fe11afdc72ee27161af5d906206e4f1d422f48e7556525324ca52a72867d3bd5  homologacao/ADN-Parametros-Municipais.json
c030666f93e6fa19d1691e5321420399d77c10d4a71496e81fd5e0e236c2a56e  homologacao/ADN-Recepcao.json
5e06b92a2cfd613ed0da125b666bbb8b3e1937cd2ef33a29072772115964b008  homologacao/CNC-Consulta.json
78000e018bf5deb314cd70873c095caaa8aaf9e0cf3c86907045cbbdb298de50  homologacao/CNC-Municipio.json
0cea4b7e66fe075275e86a5e4085cf2dcfd9b72c659fad2bd396652274fd2908  homologacao/CNC-Recepcao.json
87b717718e030eb3541cca710c62cf822ba78061cecbc9aa14253479ee18e689  homologacao/Sefin-Nacional.json
```

## Swaggers v2 (ambiente 2, leiaute 1.02): não obtidos

`https://sefin.nfse.gov.br/v2/docs/index` e `https://adn.nfse.gov.br/v2/docs/index.html` exigem
certificado ICP-Brasil e não abrem a partir do ambiente de execução. Não há cópia pública conhecida.
Não inventar paths: até o JSON existir, a v2 usa só o que o XSD 1.02 e a NT 009 dizem
(`docs/pesquisa/inventario-api.md`, seção T-002). Para fechar: abrir a página com o certificado, salvar o
`swagger/v1/swagger.json` apontado por ela em `producao/Sefin-Nacional-v2.json` e
`producao/ADN-v2.json` e acrescentar os hashes aqui.
