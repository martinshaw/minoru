<?php

namespace Minoru\Laravel\Filament\Resources\Settings\Pages;

use Filament\Resources\Pages\ListRecords;
use Minoru\Laravel\Filament\Resources\Settings\SettingResource;

class ListSettings extends ListRecords
{
    protected static string $resource = SettingResource::class;
}
