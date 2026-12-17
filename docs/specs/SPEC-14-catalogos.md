# SPEC-14: Catálogos de domínio

Cobre: C-01 a C-04.

## O que entra

| Catálogo | Fonte oficial | Arquivo |
|---|---|---|
| Municípios (IBGE) | Anexo A | `resources/catalogos/municipios.php` |
| Países (ISO 3166-1 alfa-2) | Anexo A | `paises.php` |
| Serviços nacionais (`cTribNac`, 6 dígitos) | Anexo B | `servicos.php` |
| NBS (9 dígitos) | Anexo B | `nbs.php` |
| Indicadores de operação IBS/CBS (`cIndOp`) | Anexo C / Anexo VII da NT 009 | `indicadores_operacao.php` |
| Rejeições com dica | Anexos I e II (abas RN) + `armadilhas.md` | `rejeicoes.php` |

Cada arquivo começa com cabeçalho: fonte, versão do anexo, data. Formato: array PHP simples
(carrega rápido com opcache, não precisa de banco).

## Uso

```php
Catalogo::municipios()->buscar('Ribeirão Preto');      // código IBGE
Catalogo::municipios()->existe('3543402');
Catalogo::servicos()->descricao('010401');
Catalogo::servicos()->buscar('desenvolvimento');
Catalogo::nbs()->existe($codigoNbs);
Catalogo::indicadoresDeOperacao()->obter($cIndOp);
```

Serve para autocompletar em telas do usuário e para mensagens de erro melhores. A DPS **não**
bloqueia código ausente do catálogo: emite aviso (`nfse.catalogos.estrito = false` por padrão),
porque a tabela embarcada pode estar atrás da oficial.

## Atualização

`tools/importar-catalogos <pasta-com-xlsx>` converte as planilhas oficiais nos arquivos PHP. Só
desenvolvimento. A dependência de leitura de planilha fica em `require-dev`.

As planilhas vêm de gov.br (o usuário fornece) ou, como origem provisória registrada no
cabeçalho, de `rafael-negrao/nfse-nacional-service/doc/anexos/`.

## Critérios de aceite

- Importador determinístico.
- Testes de busca e existência com amostras conhecidas.
- Catálogos carregam sob demanda (não no boot do provider).
