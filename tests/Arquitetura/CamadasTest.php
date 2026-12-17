<?php

declare(strict_types=1);

// FF-02: direção das dependências (ADR-0001).

arch('Dominio nao depende de Laravel nem de outras camadas')
    ->expect('Andmarruda\NfseNacional\Dominio')
    ->not->toUse([
        'Illuminate',
        'Andmarruda\NfseNacional\Aplicacao',
        'Andmarruda\NfseNacional\Infra',
        'Andmarruda\NfseNacional\Laravel',
        'Andmarruda\NfseNacional\Municipio',
    ]);

arch('Aplicacao nao depende de Infra, Laravel nem Municipio')
    ->expect('Andmarruda\NfseNacional\Aplicacao')
    ->not->toUse([
        'Illuminate',
        'Andmarruda\NfseNacional\Infra',
        'Andmarruda\NfseNacional\Laravel',
        'Andmarruda\NfseNacional\Municipio',
    ]);

arch('Infra nao depende da camada Laravel nem de Municipio')
    ->expect('Andmarruda\NfseNacional\Infra')
    ->not->toUse([
        'Andmarruda\NfseNacional\Laravel',
        'Andmarruda\NfseNacional\Municipio',
    ]);

arch('somente Laravel usa fachadas e helpers do Laravel')
    ->expect([
        'Andmarruda\NfseNacional\Dominio',
        'Andmarruda\NfseNacional\Aplicacao',
        'Andmarruda\NfseNacional\Infra',
    ])
    ->not->toUse([
        'Illuminate\Support\Facades',
        'config',
        'app',
        'resolve',
        'cache',
        'logger',
        'now',
        'storage_path',
        'base_path',
        'env',
    ]);

arch('nucleo nao usa o modulo Municipio')
    ->expect([
        'Andmarruda\NfseNacional\Dominio',
        'Andmarruda\NfseNacional\Aplicacao',
        'Andmarruda\NfseNacional\Infra',
        'Andmarruda\NfseNacional\Laravel',
    ])
    ->not->toUse('Andmarruda\NfseNacional\Municipio');

arch('codigo de producao nao tem depuracao esquecida')
    ->expect('Andmarruda\NfseNacional')
    ->not->toUse(['dd', 'dump', 'var_dump', 'die', 'exit', 'print_r', 'ray']);

arch('objetos de valor sao finais e imutaveis')
    ->expect('Andmarruda\NfseNacional\Dominio\Valores')
    ->toBeFinal()
    ->toBeReadonly();

arch('enums do dominio nao dependem de outras camadas alem de erros')
    ->expect('Andmarruda\NfseNacional\Dominio\Enums')
    ->toOnlyUse([
        'Andmarruda\NfseNacional\Dominio\Erros',
        'Andmarruda\NfseNacional\Dominio\Enums',
    ]);
