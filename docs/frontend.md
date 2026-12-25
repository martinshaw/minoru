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

Re-run generation after changing a form class.
