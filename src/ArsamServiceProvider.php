<?php

declare(strict_types=1);

namespace Arsam\Laravel;

use Illuminate\Contracts\Config\Repository as ConfigRepository;
use Illuminate\Support\ServiceProvider;

final class ArsamServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/arsam.php', 'arsam');

        $this->app->singleton(ArsamClient::class, function ($app): ArsamClient {
            /** @var ConfigRepository $config */
            $config = $app->make('config');

            return new ArsamClient(
                apiKey: $config->string('arsam.api_key', ''),
                baseUrl: $config->string('arsam.base_url', 'https://api.arsam.tech'),
                version: $config->string('arsam.version', 'v1'),
                timeout: $config->integer('arsam.timeout', 15),
                connectTimeout: $config->integer('arsam.connect_timeout', 5),
                retryTimes: $config->integer('arsam.retry.times', 2),
                retrySleepMs: $config->integer('arsam.retry.sleep_ms', 300),
            );
        });
    }

    public function boot(): void
    {
        if ($this->app->runningInConsole()) {
            $this->publishes([
                __DIR__.'/../config/arsam.php' => $this->app->configPath('arsam.php'),
            ], 'arsam-config');
        }
    }
}
