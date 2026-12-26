# Settings

Settings are PHP classes. Minoru discovers them the same way it discovers forms. When at least one setting class exists, **Settings** appears in the panel sidebar.

```bash
php artisan minoru:make:setting SiteName
```

```php
use Minoru\Laravel\Settings\Setting;

class SiteName extends Setting
{
    public static function singularName(): string
    {
        return 'Site name';
    }

    public static function slug(): string
    {
        return 'site-name';
    }

    public static function type(): string
    {
        return 'string';
    }

    public static function description(): string
    {
        return 'Public site name.';
    }

    public static function default(): mixed
    {
        return 'Northline';
    }

    public static function isPrivate(): bool
    {
        return true;
    }
}
```

Discovery paths live in `config/minoru.php`:

```php
'settings' => [
    'discover_in' => app_path('Minoru/Settings'),
    'discover_namespace' => 'App\\Minoru\\Settings',
    'route_prefix' => 'minoru/settings',
],
```

## Configurable methods

| Method | Default |
| --- | --- |
| `name()` | Alias of `singularName()` |
| `singularName()` | Headline inferred from the class name |
| `pluralName()` | Plural of the singular name |
| `slug()` | Kebab case class name, without a trailing `Setting` |
| `type()` | `string` |
| `description()` | Empty |
| `default()` | Required |
| `isPrivate()` | `true` |

`type()` is `string`, `integer`, `float`, `boolean`, or `json`.

The panel list shows the name, slug, type, description, current value, privacy, and whether the value is overridden. Editing a setting stores an override of the value and the **Is private** toggle. **Reset to default** deletes that override and restores both the class value and the class privacy default.

## Reading settings

PHP reads every setting, including private ones:

```php
use Minoru\Laravel\Facades\MinoruSetting;

MinoruSetting::get('site-name');
MinoruSetting::has('site-name');
MinoruSetting::all();
```

`minoru:generate` writes `useMinoruSetting(slug)`. The hook reads the public API, so a private setting is unavailable there.

## Public API

- `GET /minoru/settings` returns public settings
- `GET /minoru/settings/{slug}` returns one public setting

Each response includes `slug`, `name`, `singularName`, `pluralName`, `type`, `description`, and the resolved `value`. Private settings are omitted from the list. A request for a private slug returns 404.
