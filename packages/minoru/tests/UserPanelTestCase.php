<?php

namespace Minoru\Laravel\Tests;

use Minoru\Laravel\Filament\MinoruPanelProvider;
use Minoru\Laravel\Tests\Fixtures\UserPanelProvider;

abstract class UserPanelTestCase extends TestCase
{
    protected function getPackageProviders($app): array
    {
        return array_map(
            fn (string $provider): string => $provider === MinoruPanelProvider::class
                ? UserPanelProvider::class
                : $provider,
            parent::getPackageProviders($app),
        );
    }
}
