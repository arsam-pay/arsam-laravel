<?php

declare(strict_types=1);

namespace Arsam\Laravel\Tests;

use Arsam\Laravel\ArsamServiceProvider;
use Orchestra\Testbench\TestCase as Orchestra;

abstract class TestCase extends Orchestra
{
    /**
     * @return array<int, class-string>
     */
    protected function getPackageProviders($app): array
    {
        return [
            ArsamServiceProvider::class,
        ];
    }

    protected function defineEnvironment($app): void
    {
        $app['config']->set('arsam.api_key', 'arsam_test_key_123');
        $app['config']->set('arsam.base_url', 'https://api.arsam.tech');
        $app['config']->set('arsam.version', 'v1');
        $app['config']->set('arsam.retry.times', 0);
    }
}
