<?php

declare(strict_types=1);

use Andmarruda\NfseNacional\Laravel\NfseServiceProvider;

it('registra o service provider no Laravel', function () {
    expect($this->app->getProviders(NfseServiceProvider::class))->not->toBeEmpty();
});
