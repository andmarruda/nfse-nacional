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

## Pendente (T-002)

Recapturar direto da fonte, com certificado, e acrescentar: Sefin `v2`, ADN `v2`, ADN Municípios,
CNC Município, CNC Consulta. Ao recapturar, guardar a data no nome do commit e rodar a FF-01: o
diff mostra o que mudou na API.
