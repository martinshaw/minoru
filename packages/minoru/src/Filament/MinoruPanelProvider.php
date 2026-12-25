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
            $this->plugin(),
        );
    }

    public function plugin(): MinoruPlugin
    {
        return MinoruPlugin::make();
    }

    public function register(): void
    {
        if (! config('minoru.panel.enabled', true)) {
            return;
        }

        parent::register();
    }
}
