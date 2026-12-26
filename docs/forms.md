# Forms

Forms are PHP classes. Minoru discovers them the same way Filament discovers pages: when at least one form class exists, **Forms** appears in its own panel sidebar group.

```bash
php artisan minoru:make:form StudioContact
```

```php
use Filament\Forms\Components\TextInput;
use Minoru\Laravel\Forms\Form;

class StudioContact extends Form
{
    public static function slug(): string
    {
        return 'studio-contact';
    }

    public static function schema(): array
    {
        return [
            TextInput::make('name')->required(),
            TextInput::make('email')->email()->required(),
        ];
    }
}
```

## Configurable methods

| Method | Default |
| --- | --- |
| `slug()` | Kebab case class name |
| `name()` | Alias of `singularName()` |
| `singularName()` | Headline inferred from the class name |
| `pluralName()` | Plural of the singular name |
| `title()` | Alias of `name()` |
| `description()` | Empty |
| `canCreateResponse()` | `true` |
| `authGuards()` | None |
| `responseTableColumns()` | None |
| `schema()` | Required |
| `createRules()` / `updateRules()` | Merged with schema rules |
| `beforeValidate()` / `beforeStore()` | Return the data unchanged |
| `canDeleteResponse()` | `true` |

The Forms index lists name, response count, and whether the form accepts responses. Breadcrumbs and the view page title use the form name. The responses list uses the plural name. The view page shows only the definition fields that return an editable value. Response table cells for select and radio fields show the option caption, with the stored value in small text underneath. Opening a response shows every submitted field, with option labels and uploaded file names. Export downloads the current response list as CSV or Excel, including every submitted field.

## Editable values

```php
public static function singularName(): string|EditableValue
{
    return static::editable('string', 'Studio contact');
}
```

Client changes are stored in `minoru_form_settings` and used when the form is displayed and submitted.

## HTTP

Responses are available under `/minoru/forms/{form}`:

- `GET /{form}` definition
- `POST /{form}/responses` create
- `GET|PATCH|DELETE /{form}/responses/{response}`

Create and update accept Laravel precognition. Create accepts an `Idempotency-Key` header.

`MinoruForm::findOrFail($slug)` returns the same definition for an Inertia page. `Form`, `FormResponse`, and `FormSetting` are the Eloquent models. See [PHP models, support classes, and facades](php.md).
