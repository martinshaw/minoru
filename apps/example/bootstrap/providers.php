<?php

use App\Providers\AppServiceProvider;
use App\Providers\Filament\MinoruPanelProvider;
use App\Providers\FortifyServiceProvider;

return [
    AppServiceProvider::class,
    FortifyServiceProvider::class,
    MinoruPanelProvider::class,
];
