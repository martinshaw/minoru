# Frontend hooks

```bash
php artisan minoru:generate
```

Generation writes strict TypeScript into `resources/js/minoru`:

- `forms/studio-contact.ts` data, stored, and error types
- `hooks/useStudioContactForm.ts` a hook around Inertia `useForm`

```tsx
const form = useStudioContactForm();

await form.validate();
await form.create();
```

The hook exposes typed `data` and `errors`, precognitive validation, create, update, delete, and an optional idempotency key. File forms submit `FormData`.

Re-run generation after changing a form class.
