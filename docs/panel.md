# Panel and authentication

Minoru registers a Filament panel. The default panel path is `/client`. Form API routes stay under `/minoru/forms`. Setting read routes stay under `/minoru/settings`. The panel path and login mode live in `config/minoru.php`.

The sidebar groups **Forms**, **Articles**, **Settings**, and **System**. Forms and Settings appear when at least one matching class exists. Users appear under System when `MinoruPlugin::users()` is on. Article types stay in the Articles group as a read-only list.

## Filament login

```php
'auth' => 'filament',
```

The panel uses Filament's login page. Users must implement `Filament\Models\Contracts\FilamentUser` and return true from `canAccessPanel()`.

The panel returns a full HTML document. From an Inertia page, link to it with a normal anchor such as `<a href="/client">`, so the browser loads the panel as its own page.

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

## Users and passwords

User management stays off until the panel declaration turns it on:

```php
use Minoru\Laravel\Filament\MinoruPanel;
use Minoru\Laravel\Filament\MinoruPlugin;

return MinoruPanel::configure(
    $panel->default(),
    MinoruPlugin::make()
        ->users(panelColumn: 'is_panel')
        ->passwordReset(),
);
```

`users()` adds a Users resource. Panel users can create accounts, edit names and emails, and reset any user's password. `panelColumn` is optional. When it is set, the form includes a panel-access toggle for that column.

`passwordReset()` adds Filament's password reset pages to the panel login. Those pages email a reset link to users who can access the panel.

When the application declares its own panel provider, set `minoru.panel.enabled` to `false` so the package panel is not registered twice.
