# Panel and authentication

Minoru registers a Filament panel. The default panel path is `/client`. Form API routes stay under `/minoru/forms`. The panel path and login mode live in `config/minoru.php`.

## Filament login

```php
'auth' => 'filament',
```

The panel uses Filament's login page. Users must implement `Filament\Models\Contracts\FilamentUser` and return true from `canAccessPanel()`.

## Application login

```php
'auth' => 'application',
'login_url' => '/login',
```

Unauthenticated visitors are sent to the application login route. The panel still requires an authenticated user who can access the panel.

## Existing Filament panels

Attach Minoru to a panel you already own:

```php
use Minoru\Laravel\Filament\MinoruPlugin;

$panel->plugin(MinoruPlugin::make());
```

`MinoruPanel::configure($panel)` applies the package defaults used by the bundled panel provider.
