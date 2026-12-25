<?php

namespace Minoru\Laravel\Filament;

use Filament\Panel;
use Filament\PanelProvider;

class MinoruPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return MinoruPanel::configure(
            $panel->default(),
        );
    }

    public function register(): void
    {
        if (! config('minoru.panel.enabled', true)) {
            return;
        }

        parent::register();
    }
}
