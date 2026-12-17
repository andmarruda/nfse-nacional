<?php

declare(strict_types=1);

namespace Andmarruda\NfseNacional\Tests\Aceitacao;

use Andmarruda\NfseNacional\Laravel\NfseServiceProvider;
use Andmarruda\NfseNacional\Tests\TestCase;

final class ServiceProviderTest extends TestCase
{
    public function test_registra_o_service_provider_no_laravel(): void
    {
        $app = $this->app;

        $this->assertNotNull($app);
        $this->assertNotEmpty($app->getProviders(NfseServiceProvider::class));
    }
}
