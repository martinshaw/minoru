<?php

namespace Minoru\Laravel\Filament;

use Filament\Contracts\Plugin;
use Filament\Panel;
use Minoru\Laravel\Filament\Resources\Forms\FormResource;
use Minoru\Laravel\Filament\Widgets\FormsOverviewWidget;

class MinoruPlugin implements Plugin
{
    public static function make(): static
    {
        return app(static::class);
    }

    public function getId(): string
    {
        return 'minoru';
    }

    public function register(Panel $panel): void
    {
        $panel
            ->resources([
                FormResource::class,
            ])
            ->widgets([
                FormsOverviewWidget::class,
            ]);
    }

    public function boot(Panel $panel): void
    {
        //
    }
}
