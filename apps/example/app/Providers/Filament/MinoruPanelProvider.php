<?php

namespace App\Providers\Filament;

use Filament\Panel;
use Filament\PanelProvider;
use Minoru\Laravel\Filament\MinoruPanel;
use Minoru\Laravel\Filament\MinoruPlugin;

class MinoruPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return MinoruPanel::configure(
            $panel->default(),
            MinoruPlugin::make()
                ->users(panelColumn: 'is_panel')
                ->passwordReset(),
        );
    }
}
