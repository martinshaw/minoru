# Frontend hooks

```bash
php artisan minoru:generate
```

Generation writes strict TypeScript into `resources/js/minoru`:

- `forms/studio-contact.ts` data, stored, and error types
- `hooks/useMinoruForm.ts` one hook around Inertia `useForm`
- `hooks/useMinoruSetting.ts` reads one public setting

```tsx
const form = useMinoruForm('studio-contact');

await form.validate();
await form.create();
```

The slug selects the typed `data` and `errors` for that form. The hook exposes precognitive validation, create, update, delete, and an optional idempotency key. File forms submit `FormData`.

```tsx
const setting = useMinoruSetting('public-tagline');
```

`useMinoruSetting` fetches `/minoru/settings/{slug}`. Private settings return 404. See [Settings](settings.md).

Article components and hooks are scaffolded when the first article type or article is created. See [Articles](articles.md).

Load the same payloads on the server with the facades, then pass them as `initial` data:

```php
use Minoru\Laravel\Facades\MinoruArticle;
use Minoru\Laravel\Facades\MinoruForm;

$articles = MinoruArticle::search(['type' => 'journal', 'limit' => 6]);
$article = MinoruArticle::findOrFail('opening-note');
$form = MinoruForm::findOrFail('studio-contact');
```

`MinoruArticle::search()` accepts the same filters as the public article API. `find()`, `meta()`, and `content()` return null for a missing article or a draft. `related()` and `sameTags()` return metadata for the other published articles. `MinoruForm::find()` returns the definition used by `GET /minoru/forms/{form}`. `MinoruForm::search()` matches a form slug, name, or title. The models, controller support classes, and every facade method are listed in [PHP models, support classes, and facades](php.md).

Re-run generation after changing a form class.
