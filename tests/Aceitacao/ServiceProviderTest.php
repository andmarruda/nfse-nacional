<?php

declare(strict_types=1);

use Andmarruda\NfseNacional\Laravel\NfseServiceProvider;
use Illuminate\Foundation\Application;

it('registra o service provider no Laravel', function () {
    /** @var Application $app */
    $app = app();

    expect($app->getProviders(NfseServiceProvider::class))->not->toBeEmpty();
});
