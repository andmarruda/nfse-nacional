# SPEC-02: Configuração, ambientes e catálogo de endpoints

Cobre: bases de `inventario-api.md` seção 2; ADR-0004; FF-01, FF-12.

## `config/nfse.php` (forma)

```php
return [
    'ambiente' => env('NFSE_AMBIENTE', 'producao_restrita'),
    'geracao'  => env('NFSE_GERACAO', 'v1'),           // geração de endpoint padrão

    'emitentes' => [
        'driver' => env('NFSE_EMITENTES', 'config'),   // config | eloquent | classe própria
        'padrao' => 'principal',
        'lista'  => [
            'principal' => [
                'certificado' => env('NFSE_CERTIFICADO'),
                'senha'       => env('NFSE_CERTIFICADO_SENHA'),
                'municipio'   => env('NFSE_MUNICIPIO'),
                'padroes'     => ['simples_nacional' => null, 'serie' => '1'],
            ],
        ],
    ],

    'sistemas' => [
        'sefin' => [
            'v1' => ['producao' => 'https://sefin.nfse.gov.br/SefinNacional',
                     'producao_restrita' => 'https://sefin.producaorestrita.nfse.gov.br/SefinNacional'],
            'v2' => ['producao' => 'https://sefin.nfse.gov.br/v2', 'producao_restrita' => null],
        ],
        'adn_contribuintes' => [...], 'adn_parametrizacao' => [...], 'adn_danfse' => [...],
    ],

    'leiautes' => [
        // ambiente.geracao => lista ordenada de [a_partir_de, leiaute]
        'producao.v1'          => [['2026-01-01', '1.01']],
        'producao.v2'          => [['2026-12-08', '1.02']],
        'producao_restrita.v1' => [...],
        'producao_restrita.v2' => [['2026-12-07', '1.02']],
    ],

    'http'         => ['timeout' => 30, 'connect_timeout' => 10, 'tentativas' => 2, 'ca_bundle' => null],
    'limites'      => ['adn' => ['intervalo_ms' => 6000]],
    'emissao'      => ['recuo_dh_emi_segundos' => 60, 'fuso' => 'America/Sao_Paulo'],
    'persistencia' => ['habilitada' => false, 'conexao' => null, 'guardar_xml' => true],
    'danfse'       => ['driver' => 'local'],
    'municipio'    => ['habilitado' => false],
];
```

Valores `[VERIFICAR]` do inventário (bases v2, base de produção restrita) entram como estão e são
corrigidos na T-002/T-003. `null` em uma base significa "não disponível": usar lança
`EndpointIndisponivel` com mensagem dizendo qual chave de configuração preencher.

## `Ambiente`

Enum `Producao` (tpAmb 1) e `ProducaoRestrita` (tpAmb 2). Conversões: `tpAmb()` para XML e JSON
da Sefin; `nomeAdn()` devolve `PRODUCAO` ou `HOMOLOGACAO`. Aceita `homologacao` como sinônimo de
`producao_restrita` na configuração.

## `CatalogoDeOperacoes`

Lista fechada, em código, de todas as operações: identificador, sistema, método HTTP, path com
parâmetros, recurso do inventário (`R-xx`), papel (contribuinte ou município), situação (ativa,
suspensa, planejada).

```php
Operacao::SefinEmitir          // sefin · POST /nfse · R-01
Operacao::SefinConsultarNfse   // sefin · GET /nfse/{chaveAcesso} · R-02
...
```

`ResolvedorDeEndpoint::url(Operacao, Ambiente, geracao, array $parametros = [], ?string $emitente = null, ?string $municipio = null): string`
junta a base da configuração ao path. Precedência da base: `sobreposicoes.emitentes.<nome>`, depois
`sobreposicoes.municipios.<codigo>`, depois `sistemas` (mesma forma: sistema → geração → ambiente → base).
Sistema sem a geração pedida usa a `v1` (só Sefin e ADN têm `v2`). O resolvedor fica em `Aplicacao` e
recebe o array de configuração; não lê `config()`.

O catálogo marca R-52 como parte de R-51: os dois são `GET /DFe/{NSU}` no ADN Municípios. As exclusões de
FF-01 são `GET /DANFSe` e `GET /ParametrosMunicipais` da Sefin.

## Regras

1. Parâmetros de path passam por `rawurlencode`. Chave, Id de DPS e NSU são validados pelos
   seus tipos antes (SPEC-05).
2. Nenhuma URL absoluta do governo aparece fora de `config/nfse.php`.
3. Ambiente, geração e emitente formam o **contexto** da chamada; a fachada permite trocá-los
   por chamada (`Nfse::ambiente()`, `::geracao()`, `::emitente()`), de forma imutável (cada
   chamada devolve novo gerente, sem estado global alterado).

## Critérios de aceite

- FF-01 passa: toda entrada dos Swaggers está no catálogo ou na lista de exclusões
  (`GET /DANFSe` e `GET /ParametrosMunicipais` da Sefin, que respondem 501).
- FF-12 passa.
- Teste: trocar a base de `sefin.v1.producao` na configuração muda a URL final sem tocar código.
- Teste: sobreposição por município (`'3511102' => [...]`) tem precedência sobre a base nacional.
