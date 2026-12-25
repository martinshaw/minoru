<?php

namespace Minoru\Laravel\Tests\Fixtures;

use Filament\Panel;
use Minoru\Laravel\Filament\MinoruPanelProvider;
use Minoru\Laravel\Filament\MinoruPlugin;

class UserPanelProvider extends MinoruPanelProvider
{
    public function plugin(): MinoruPlugin
    {
        return MinoruPlugin::make()
            ->users(panelColumn: 'panel')
            ->passwordReset();
    }

    public function panel(Panel $panel): Panel
    {
        return parent::panel($panel);
    }
}
