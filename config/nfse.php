<?php

declare(strict_types=1);

$adn = static fn(string $caminho): array => [
    'v1' => [
        'producao' => 'https://adn.nfse.gov.br' . $caminho,
        'producao_restrita' => 'https://adn.producaorestrita.nfse.gov.br' . $caminho,
    ],
];

return [
    /*
    | Ambiente: producao ou producao_restrita (sinônimo: homologacao).
    | Geração padrão de endpoint: v1 (leiaute 1.01) ou v2 (leiaute 1.02).
    */
    'ambiente' => env('NFSE_AMBIENTE', 'producao_restrita'),
    'geracao' => env('NFSE_GERACAO', 'v1'),

    'emitentes' => [
        'driver' => env('NFSE_EMITENTES', 'config'), // config | eloquent | classe própria
        'padrao' => 'principal',
        'lista' => [
            'principal' => [
                'certificado' => env('NFSE_CERTIFICADO'),
                'senha' => env('NFSE_CERTIFICADO_SENHA'),
                'municipio' => env('NFSE_MUNICIPIO'),
                'padroes' => ['simples_nacional' => null, 'serie' => '1'],
            ],
        ],
    ],

    /*
    | Bases por sistema, geração e ambiente. `null` = indisponível: usar lança EndpointIndisponivel.
    | Só a Sefin e o ADN têm geração v2; um sistema sem a geração pedida usa a v1.
    | [VERIFICAR] base da v2 em produção restrita (T-003).
    */
    'sistemas' => [
        'sefin' => [
            'v1' => [
                'producao' => 'https://sefin.nfse.gov.br/SefinNacional',
                'producao_restrita' => 'https://sefin.producaorestrita.nfse.gov.br/SefinNacional',
            ],
            'v2' => [
                'producao' => 'https://sefin.nfse.gov.br/v2',
                'producao_restrita' => null,
            ],
        ],
        'adn_contribuintes' => $adn('/contribuintes'),
        'adn_municipios' => $adn('/municipios'),
        'adn_recepcao' => $adn('/adn'),
        'adn_parametrizacao' => $adn('/parametrizacao'),
        'adn_danfse' => $adn('/danfse'),
        'cnc_recepcao' => $adn('/cnc'),
        'cnc_municipio' => $adn('/cnc/municipio'),
        'cnc_consulta' => $adn('/cnc/consulta'),
    ],

    /*
    | Sobreposições, com a mesma forma de 'sistemas' (sistema => geracao => ambiente => base).
    | Precedência: emitente, depois município, depois a base nacional.
    | Exemplo: 'municipios' => ['3511102' => ['sefin' => ['v1' => ['producao' => 'https://…']]]]
    */
    'sobreposicoes' => [
        'emitentes' => [],
        'municipios' => [],
    ],

    /*
    | Qual leiaute vale em cada ambiente.geração, a partir de qual data (YYYY-MM-DD).
    | Única fonte das datas de transição (ADR-0004).
    */
    'leiautes' => [
        'producao.v1' => [['2026-01-01', '1.01']],
        'producao.v2' => [['2026-12-08', '1.02']],
        'producao_restrita.v1' => [['2026-01-01', '1.01']],
        'producao_restrita.v2' => [['2026-12-07', '1.02']],
    ],

    // ADR-0010: perfil de assinatura XML: sha1 (padrão, aceito pela Sefin em campo), sha256, sha256-exc.
    'assinatura' => ['perfil' => 'sha1'],

    // tentativas = total por requisição segura (GET/HEAD), contando a primeira.
    // intervalo_minimo_ms: por prefixo de host. O ADN respondeu 429 em chamadas seguidas e
    // funcionou com 6 a 8 s de intervalo (A-04, [CAMPO]).
    'http' => [
        'timeout' => 30,
        'connect_timeout' => 10,
        'tentativas' => 2,
        'ca_bundle' => null,
        'registrar_corpo' => false,
        'intervalo_minimo_ms' => ['adn' => 6000],
    ],
    'limites' => ['adn' => ['intervalo_ms' => 6000]],
    'emissao' => ['recuo_dh_emi_segundos' => 60, 'fuso' => 'America/Sao_Paulo'],
    'persistencia' => ['habilitada' => false, 'conexao' => null, 'guardar_xml' => true],
    'danfse' => ['driver' => 'local'],
    'municipio' => ['habilitado' => false],
];
