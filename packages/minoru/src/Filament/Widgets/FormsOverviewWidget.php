<?php

namespace Minoru\Laravel\Filament\Widgets;

use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Minoru\Laravel\Forms\FormRegistry;
use Minoru\Laravel\Models\Form;
use Minoru\Laravel\Models\FormResponse;

class FormsOverviewWidget extends StatsOverviewWidget
{
    public static function canView(): bool
    {
        return app(FormRegistry::class)->hasForms();
    }

    protected function getStats(): array
    {
        return [
            Stat::make('Forms', Form::query()->count()),
            Stat::make('Responses', FormResponse::query()->count()),
        ];
    }
}
