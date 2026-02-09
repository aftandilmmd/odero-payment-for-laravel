<?php

namespace Aftandilmmd\OderoPaymentLaravel\Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->app['config']->set('odero.api_key', 'test-api-key');
        $this->app['config']->set('odero.secret_key', 'test-secret-key');
        $this->app['config']->set('odero.sandbox', true);
        $this->app['config']->set('odero.region', 'az');
    }
}
