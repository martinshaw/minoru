<?php

namespace Minoru\Laravel\Filament;

use Filament\Panel;
use Minoru\Laravel\Filament\Resources\Forms\FormResource;
use Minoru\Laravel\Filament\Widgets\FormsOverviewWidget;
use Minoru\Laravel\Http\Middleware\RedirectToApplicationLogin;

class MinoruPanel
{
    public static function configure(Panel $panel): Panel
    {
        $auth = config('minoru.panel.auth', 'filament');

        $panel
            ->id(config('minoru.panel.id', 'minoru'))
            ->path(config('minoru.panel.path', 'minoru'))
            ->authGuard(config('minoru.panel.auth_guard', 'web'))
            ->brandName(static::brandName())
            ->resources([
                FormResource::class,
            ])
            ->widgets([
                FormsOverviewWidget::class,
            ]);

        if ($auth === 'application') {
            $panel->middleware([
                RedirectToApplicationLogin::class,
            ], isPersistent: true);
        } else {
            $panel->login();
        }

        return $panel;
    }

    public static function brandName(): string
    {
        $site = config('minoru.branding.site_name');
        $client = config('minoru.branding.client_name');

        if ($site && $client) {
            return $site.' for '.$client;
        }

        return $site ?: 'Minoru';
    }
}
