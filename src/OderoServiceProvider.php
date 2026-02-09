<?php

namespace Aftandilmmd\OderoPaymentLaravel;

use Aftandilmmd\OderoPayment\Contracts\OderoServiceInterface;
use Aftandilmmd\OderoPayment\OderoFactory;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\ServiceProvider;

class OderoServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/odero.php', 'odero');

        $this->app->singleton(OderoServiceInterface::class, function ($app) {
            $config = config('odero');
            $logger = null;

            if ($config['logging']['enabled'] ?? false) {
                $logger = Log::channel($config['logging']['channel'] ?? 'stack');
            }

            return OderoFactory::create($config, logger: $logger);
        });

        $this->app->alias(OderoServiceInterface::class, 'odero');
    }

    public function boot(): void
    {
        $this->publishes([
            __DIR__.'/../config/odero.php' => config_path('odero.php'),
        ], 'odero-config');
    }
}
