<?php

declare(strict_types=1);

namespace Andmarruda\NfseNacional\Tests;

use Andmarruda\NfseNacional\Laravel\NfseServiceProvider;
use Orchestra\Testbench\TestCase as Base;

abstract class TestCase extends Base
{
    protected function getPackageProviders($app): array
    {
        return [NfseServiceProvider::class];
    }
}
