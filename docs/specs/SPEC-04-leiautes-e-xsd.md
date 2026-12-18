# SPEC-04: Leiautes, XSD e serialização

Cobre: `inventario-api.md` seção 9; ADR-0003; A-15, A-16; FF-03, FF-05, FF-06, FF-12.

## Pacotes XSD

`resources/xsd/<pacote>/` guarda cada pacote oficial como foi publicado, sem edição:

| Pasta | Pacote | Leiaute |
|---|---|---|
| `1.00/`, `1.01/`, `1.01-prodrest-<data>/`, `1.02-<data>/` | pacotes oficiais, um por pasta (ver `PROCEDENCIA.md` de cada) | 1.00, 1.01, 1.02 |

Cada pasta leva um `PROCEDENCIA.md`: de onde veio, data, hash dos arquivos. Origem preferida:
gov.br. Origem aceita enquanto o usuário não fornece o oficial: cópias em
`rafael-negrao/nfse-nacional-service/doc/schemas-oficiais`, registrando isso na procedência.

## Gerador de metadados

`tools/gerar-leiaute [<pasta-xsd> <saída.php>]` (sem argumentos gera `resources/leiautes/<pasta>.php` para todos os pacotes; `composer gerar-leiautes`), só para desenvolvimento (não entra no autoload de
produção). Lê os XSD com DOM e grava um array PHP:

```php
return [
    'versao' => '1.01',
    'raizes' => ['DPS' => 'TCDPS', 'NFSe' => 'TCNFSe', 'pedRegEvento' => ..., 'evento' => ...],
    'tipos'  => [
        'TCInfDPS' => [
            'elementos' => [   // na ordem do XSD
                ['nome' => 'tpAmb', 'tipo' => 'TSTipoAmbiente', 'min' => 1, 'max' => 1],
                ['escolha' => [...]],          // xs:choice
                ...
            ],
            'atributos' => [['nome' => 'Id', 'tipo' => 'TSIdDPS', 'uso' => 'required']],
        ],
    ],
    'simples' => [
        'TSSerieDPS' => ['base' => 'string', 'padroes' => [...], 'enum' => null, 'max' => 5],
    ],
];
```

Tipos de `base` vêm qualificados (`xs:string`, ou o nome de outro tipo simples); tipo anônimo vira entrada `Pai.elemento`; `max` nulo = `unbounded`; `ref` aparece como `['nome' => 'Signature', 'ref' => 'ds:Signature', ...]`; `sequence` e `choice` aninhados aparecem como `['sequencia' => ...]` e `['escolha' => ['opcoes' => ...]]`. Construção fora do suportado faz o gerador falhar.

Precisa tratar: `sequence`, `choice`, `minOccurs`/`maxOccurs`, tipos anônimos, `include`,
atributos, enumerações, `pattern`, tamanhos.

## Contrato `Leiaute`

Ver `arquitetura/visao-geral.md`. Implementação base `LeiauteGuiadoPorMetadados` faz o trabalho
genérico:

- **Serializar:** percorre os metadados do tipo raiz; para cada elemento busca o valor na árvore
  do documento pelo caminho; emite na ordem do XSD; omite opcionais vazios; resolve `choice` pelo
  ramo que tem valor (dois ramos preenchidos é erro local).
- **Ler:** XML → árvore por caminho + objetos de domínio.
- **Formatar** por tipo simples: data, data-hora com fuso, decimais com casas fixas.

Cada versão (`LeiauteV101`, `LeiauteV102`) estende a base e declara **ajustes**:

```php
protected function ajustes(): array {
    return [
        new MoverCampo(de: 'finNFSe', para: 'IBSCBS.finNFSe'),
        new FundirGrupo(...),
        new CampoIndisponivel('IBSCBS.imovel', 'Sem equivalente no leiaute 1.01'),
    ];
}
```

A árvore do domínio usa os caminhos do **leiaute mais novo** como forma canônica. Ajustes
convertem para os mais antigos. Campo sem equivalente no leiaute escolhido gera
`CampoNaoSuportadoNoLeiaute`, antes do envio.

## Validador XSD

`ValidadorXsd::validar(string $xml, Leiaute $l, string $raiz): void` com `DOMDocument::schemaValidate`.
Erros do libxml são traduzidos para `ErroDeValidacao` com caminho do elemento e mensagem em
português quando o padrão for reconhecível (campo obrigatório ausente, valor fora do enum,
tamanho). A mensagem cita o leiaute usado (A-16).

A validação roda sempre antes de assinar. Pode ser desligada por configuração só para diagnóstico.

## `ResolvedorDeLeiaute`

`para(Ambiente, string $geracao, DateTimeInterface $quando): Leiaute`, lendo `nfse.leiautes`.
Leiaute inexistente no pacote instalado gera erro pedindo atualização do pacote.

Ao **ler** XML, o leiaute é escolhido pelo conteúdo, não pela data: tenta o atributo `versao` e,
como ele não basta (ver inventário), valida em cascata do mais novo para o mais antigo.

## Critérios de aceite

- FF-06: gerador é determinístico (mesma entrada, mesmo arquivo byte a byte).
- FF-03: o conjunto de fixtures de DPS (SPEC-05) valida em todos os leiautes em que cada fixture
  é suportada; as não suportadas falham com `CampoNaoSuportadoNoLeiaute`, nunca com XML inválido.
- FF-05: XMLs de NFS-e e eventos guardados em `tests/Fixtures/xml/<leiaute>/` são lidos e, quando
  re-serializados (DPS interna), continuam válidos.
- Teste: XML sem nenhum prefixo de namespace e com `xmlns="http://www.sped.fazenda.gov.br/nfse"`
  (é o `targetNamespace` dos XSD 1.01; conferir no pacote 1.02).
- Adicionar um leiaute fictício "9.99" num teste (copiando o 1.02 e movendo um campo) exige só:
  pasta XSD, metadados gerados, classe com um ajuste e uma linha de configuração.
