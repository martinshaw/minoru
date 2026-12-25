<?php

namespace Minoru\Laravel\Filament\Resources\Forms\Pages;

use Filament\Resources\Pages\ListRecords;
use Minoru\Laravel\Filament\Resources\Forms\FormResource;

class ListForms extends ListRecords
{
    protected static string $resource = FormResource::class;
}
