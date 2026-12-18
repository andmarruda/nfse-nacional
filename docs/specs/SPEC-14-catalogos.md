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
desenvolvimento. Execução (T-027): o importador usa um leitor de `.xlsx` próprio e mínimo
(`tools/LeitorDeXlsx.php`, só `ext-zip` e SimpleXML), sem dependência nova em `require-dev`.

As planilhas vêm de gov.br (o usuário fornece) ou, como origem provisória registrada no
cabeçalho, de `rafael-negrao/nfse-nacional-service/doc/anexos/`.

## Critérios de aceite

- Importador determinístico.
- Testes de busca e existência com amostras conhecidas.
- Catálogos carregam sob demanda (não no boot do provider).

## Notas da execução (T-027)

- Arquivos gerados: `municipios`, `paises`, `servicos`, `nbs`, `indicadores_operacao`, `rejeicoes`.
  Cada um traz no cabeçalho a planilha de origem, a versão (do nome do arquivo) e o SHA-256 dela;
  não há data de execução, para o importador ser determinístico (há teste que regera e compara).
- Cada item é um array com `descricao` e campos extras (`uf`, `item`/`subitem`/`desdobro`, `tipo`,
  `local`, `regra`/`aplicacao`/`efeito`/`origem`, `armadilha`/`dica`). A classe é `Dominio\Catalogos\Tabela`
  e `Catalogo::<nome>()` a entrega. `buscar()` e `todos()` devolvem listas com o campo `codigo`,
  porque o PHP converte chaves como `"3543402"` em inteiro.
- O Excel guarda o código de serviço como número: `10101` vira `010101` (6 dígitos). NBS só com os
  códigos folha de 9 dígitos.
- Anexo A: a coluna de sigla da UF vem preenchida só em algumas linhas; a sigla sai da tabela de
  UFs do importador e as siglas que a planilha traz servem de conferência.
- `indicadores_operacao` vem do Anexo C v1.01. O Anexo VII da NT 009 (v1.03.00), mais novo, ainda
  não está no repositório: quando estiver, rodar o importador de novo.
- `rejeicoes` junta as abas de regras de negócio dos Anexos I e II (primeira ocorrência de cada
  código) e a dica de `docs/pesquisa/armadilhas.md` para os códigos que ela cita.
- O aviso de código fora do catálogo na DPS (`nfse.catalogos.estrito`) entra com a camada Laravel
  (SPEC-02/T-060); aqui só existem os catálogos.
