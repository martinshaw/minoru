<?php

namespace Minoru\Laravel\Filament;

use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Panel;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\View\Middleware\ShareErrorsFromSession;
use Minoru\Laravel\Http\Middleware\RedirectToApplicationLogin;

class MinoruPanel
{
    public static function configure(Panel $panel, ?MinoruPlugin $plugin = null): Panel
    {
        $auth = config('minoru.panel.auth', 'filament');
        $plugin ??= MinoruPlugin::make();

        $panel
            ->id(config('minoru.panel.id', 'minoru'))
            ->path(config('minoru.panel.path', 'client'))
            ->authGuard(config('minoru.panel.auth_guard', 'web'))
            ->brandName(static::brandName())
            ->navigationGroups(['Forms', 'Articles', 'Settings', 'System'])
            ->middleware([
                DisableBladeIconComponents::class,
                EncryptCookies::class,
                AddQueuedCookiesToResponse::class,
                StartSession::class,
                ShareErrorsFromSession::class,
                PreventRequestForgery::class,
                AuthenticateSession::class,
                SubstituteBindings::class,
                DispatchServingFilamentEvent::class,
            ])
            ->authMiddleware([
                Authenticate::class,
            ]);

        if (! $panel->hasPlugin($plugin->getId())) {
            $panel->plugin($plugin);
        }

        if ($auth === 'application') {
            $panel->middleware([
                RedirectToApplicationLogin::class,
            ], isPersistent: true);
        } else {
            $panel->login();

            if ($plugin->hasPasswordReset()) {
                $panel->passwordReset();
            }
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
