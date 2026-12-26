# Minoru

Minoru is a Laravel CMS package. It adds a Filament panel, code-defined forms, settings, articles, and generated TypeScript hooks for Inertia.

Current package version: `0.3.5`. Pushing a `v*` tag that matches `packages/minoru/composer.json` publishes a GitHub release with the package archive. Docs deploy from `master`.

This repository is a monorepo:

- `packages/minoru` — the Composer package `martinshaw/minoru`
- `apps/example` — a Northline studio site that uses the package
- `docs` — documentation source
- `pages` — the GitHub Pages site

## Requirements

- PHP 8.3 or newer
- Laravel 13
- Filament 5
- Laravel AI, when article SEO generation is enabled

## Install

```bash
composer require martinshaw/minoru
php artisan minoru:install
```

The install command publishes configuration and migrations, asks for the panel path and authentication mode, runs migrations, and generates frontend types when form classes already exist. Use `--no-interaction` to accept the defaults.

Create a panel user, then open `/client`:

```bash
php artisan make:filament-user
```

Details: [Install wizard](docs/install.md) and [Getting started](docs/getting-started.md).

## Panel

The default panel path is `/client`. Form API routes stay under `/minoru/forms`. Setting read routes stay under `/minoru/settings`. Article read routes stay under `/minoru/articles`. The sidebar groups Forms, Articles, Settings, and System.

Filament login is the default. Set `auth` to `application` to send visitors to the application's own login route. Attach Minoru to an existing panel with `MinoruPlugin::make()`.

User management and password reset stay off until the panel declaration turns them on:

```php
MinoruPlugin::make()
    ->users(panelColumn: 'is_panel')
    ->passwordReset();
```

From an Inertia page, link to the panel with a normal anchor such as `<a href="/client">`. Details: [Panel and authentication](docs/panel.md).

## Forms

Forms are PHP classes. Minoru discovers them the same way Filament discovers pages.

```bash
php artisan minoru:make:form StudioContact
php artisan minoru:generate
```

Responses are available under `/minoru/forms/{form}`. Create and update accept Laravel precognition. Create accepts an `Idempotency-Key` header. File fields store metadata and keep the file on the configured disk.

Details: [Forms](docs/forms.md), [Response lifecycle](docs/lifecycle.md), [Email forwarding](docs/mail.md), and [File uploads](docs/files.md).

## Settings

Settings are PHP classes with a name, slug, type, description, default value, and privacy flag. The panel can override the value and privacy. **Reset to default** deletes that override.

```bash
php artisan minoru:make:setting SiteName
```

Read a setting in PHP with `MinoruSetting::get('site-name')`. Public settings are available at `GET /minoru/settings` and through `useMinoruSetting(slug)`. Private settings stay on the server.

Details: [Settings](docs/settings.md).

## Articles

Article types are PHP classes. Articles and tags are panel records. Create them with the scaffold commands:

```bash
php artisan minoru:make:article-type Journal
php artisan minoru:make:article "Opening note" --type=journal
php artisan minoru:make:article "Themed note" --type=journal --theme
php artisan minoru:make:article-tag Process
```

An empty slug is generated on the first save. Later name changes leave the slug alone. `published_at` defaults to null, which keeps the article a draft. Public lists, search, and show requests omit drafts.

The article form uses a large rich editor with an optional HTML source view. **Generate SEO** asks Laravel AI for a title, description, and keywords when `minoru.articles.seo` is enabled.

The articles list can export and import articles as JSON. Each article has a UUID. Import creates missing UUIDs and leaves existing articles unchanged unless **Overwrite existing articles** is ticked.

Details: [Articles](docs/articles.md).

## Frontend

```bash
php artisan minoru:generate
```

Generation writes strict TypeScript into `resources/js/minoru`, including one `useMinoruForm(slug)` hook for every discovered form and `useMinoruSetting(slug)` for public settings. Article components and hooks are scaffolded when the first article type or article is created:

```tsx
const form = useMinoruForm('studio-contact');

await form.validate();
await form.create();
```

```tsx
<MinoruArticleSet type="journal" limit={6} initial={articles} hrefFor={(article) => `/blog/${article.slug}`} />
<MinoruArticleSet initial={articles}>
  {(article) => <a href={`/blog/${article.slug}`}>{article.name}</a>}
</MinoruArticleSet>
<MinoruArticle slug="opening-note" initial={article} />
```

Pass server-loaded JSON as initial data so the first render, including SSR, does not need `window`. Hooks fetch only when that initial data is absent. Details: [Frontend hooks](docs/frontend.md).

## PHP API

Controllers can use the Eloquent models, the support classes, or the facades.

| Layer | Classes |
| --- | --- |
| Models | `Form`, `FormResponse`, `FormSetting`, `ArticleType`, `Article`, `ArticleTag` |
| Support | `ArticleQuery`, `ArticlePresenter`, `ArticleReader`, `FormReader`, `ResponseWriter`, `Lifecycle` |
| Facades | `MinoruArticle`, `MinoruForm` |

```php
use Minoru\Laravel\Facades\MinoruArticle;
use Minoru\Laravel\Facades\MinoruForm;

$articles = MinoruArticle::search(['type' => 'journal', 'tag' => 'process', 'limit' => 6]);
$article = MinoruArticle::findOrFail('opening-note');
$form = MinoruForm::findOrFail('studio-contact');
```

`MinoruArticle` returns published payloads for the article components and hooks. `MinoruForm` returns form definitions and stored responses for the form hooks. Details: [PHP models, support classes, and facades](docs/php.md).

## Documentation

| Guide | File |
| --- | --- |
| Getting started | [docs/getting-started.md](docs/getting-started.md) |
| Install wizard | [docs/install.md](docs/install.md) |
| Panel and authentication | [docs/panel.md](docs/panel.md) |
| Forms | [docs/forms.md](docs/forms.md) |
| Settings | [docs/settings.md](docs/settings.md) |
| Response lifecycle | [docs/lifecycle.md](docs/lifecycle.md) |
| Email forwarding | [docs/mail.md](docs/mail.md) |
| File uploads | [docs/files.md](docs/files.md) |
| Articles | [docs/articles.md](docs/articles.md) |
| Frontend hooks | [docs/frontend.md](docs/frontend.md) |
| PHP models, support classes, and facades | [docs/php.md](docs/php.md) |
| Example application | [docs/example.md](docs/example.md) |

## Example application

```bash
cd apps/example
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate --seed
php artisan filament:assets
npm install
npm run build
npm run build:ssr
php artisan serve
php artisan inertia:start-ssr
```

Panel: `/client`  
Editor: `editor@northline.studio` / `password`  
Client: `client@northline.studio` / `password`  
Journal: `/blog`

The example panel enables user management and password reset. Details: [Example application](docs/example.md).

## Package tests

```bash
composer install --working-dir=packages/minoru
composer test --working-dir=packages/minoru
```

## Docs site

```bash
npm install --prefix pages
npm run docs:build
```

The Pages build copies every Markdown file from `docs` and publishes one page per file. Pushing a `v*` tag deploys that site through GitHub Actions.
