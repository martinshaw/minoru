# Articles

Articles and tags are database records managed in the Filament panel. Article types are PHP classes. Minoru discovers them and syncs each class into the article type table so articles keep their type id.

## Scaffold

```bash
php artisan minoru:make:article-type Journal
php artisan minoru:make:article "Opening note" --type=journal
php artisan minoru:make:article "Themed note" --type=journal --theme
php artisan minoru:make:article-tag Process
```

```php
use Minoru\Laravel\Articles\ArticleType;

class Journal extends ArticleType
{
    public static function singularName(): string
    {
        return 'Journal';
    }

    public static function slug(): string
    {
        return 'journal';
    }

    public static function themingFile(): string
    {
        return 'themes/journal.css';
    }
}
```

Discovery paths live in `config/minoru.php`:

```php
'articles' => [
    'types' => [
        'discover_in' => app_path('Minoru/ArticleTypes'),
        'discover_namespace' => 'App\\Minoru\\ArticleTypes',
    ],
],
```

`minoru:make:article-type` writes the class and scaffolds `resources/js/minoru/themes/{slug}.css`. The panel lists article types and opens a read-only view. Name, slug, and theming path come from the class. `name()` aliases `singularName()`, which defaults to a headline inferred from the class name. `pluralName()` defaults to the plural of the singular name.

On an existing install, sync matches current type rows to classes by slug and updates the name and theming path from the class. A database type that still has articles and no class stays linked, and it cannot be chosen for new articles. Import fails a row whose type slug is unknown or not discovered.

The first article type or article scaffolds the React article components, hooks, and the app theming file into `resources/js/minoru`. A type always gets a theming file under its slug. An article gets a theming file only when `--theme` is set. `minoru:generate` refreshes the generated components and hooks and leaves hand-edited theming files alone.

## Slugs and drafts

On the first save, an empty slug is generated from the name. Later name changes leave the slug alone. Editing the slug field updates it. After the article exists, changing the slug shows a warning, and saving asks for confirmation because the public article address changes.

`published_at` defaults to null. A null value is a draft. Public lists and search omit drafts, and a public show request returns 404. Any set datetime publishes the article. The form shows a clear button on **Published at** so the article can be returned to draft.

The edit form actions include **Publish** or **Unpublish**, depending on the current state. The articles table has the same control in a dropdown before the row. **Open article** appears in both places when the article is published. Set the public path in `config/minoru.php`:

```php
'articles' => [
    'public_path' => '/blog/{slug}',
],
```

Each article has a UUID, assigned when it is created and left unchanged after that. The edit form shows the UUID in small text at the bottom.

The panel article list is ordered by `created_at`, newest first.

Each save stores a plain-text copy of the HTML for search and SEO. The panel does not show that text.

## Import and export

Each article has a UUID that stays the same after later edits. The articles list can export every article as JSON, including that UUID, type, tags, author email, SEO, and HTML.

Import reads the same file. A UUID that is not already stored creates an article. A UUID that already exists is left unchanged unless **Overwrite existing articles** is ticked. That checkbox starts unticked. A slug that belongs to a different UUID is rejected for that row. Theme CSS files are not included in the export.

Existing installs need the article UUID migration:

```bash
php artisan migrate
```

## Editor

The article form uses a large rich editor. **Edit HTML source** sits below the editor and swaps it for the HTML. The SEO section is full width. On a new article the section starts collapsed and notes that SEO will be populated by AI when the article is saved. SEO fields stay editable. Saving a new article fills empty SEO fields when generation is enabled. **Generate SEO** on the edit form asks Laravel AI for a title, description, and keywords from the article name and stored text.

Configure generation in `config/minoru.php`:

```php
'articles' => [
    'seo' => [
        'enabled' => true,
        'provider' => 'openai',
        'model' => 'gpt-4.1-mini',
    ],
],
```

Provider credentials stay in the application's Laravel AI config. If generation is disabled or the provider is unset, the action reports that and does not call a model.

The article theming path stays hidden until a theming file has been generated.

## Theme order

Article content applies CSS in this order, later rules overriding earlier ones:

1. Package base stylesheet
2. App theming file
3. Type theming file
4. Article theming file, when one was scaffolded

Theme classes use BEM. The article block is `minoru-article`, with elements such as `minoru-article__meta` and `minoru-article__content`. A type theme targets `minoru-article--type-{slug}`. An article theme targets `minoru-article--{slug}`. The set block is `minoru-article-set`, with elements such as `minoru-article-set__item` and `minoru-article-set__title`. Stored article HTML has no classes, so the base stylesheet styles tags inside `minoru-article__content`.

## Public API

Read routes live under `/minoru/articles`:

- `GET /minoru/articles` returns published article metadata. Query filters are `search`, `type`, `type_in`, `type_except`, `tag`, `tag_in`, `tag_except`, and `limit`.
- `GET /minoru/articles/{slug}` returns the full published article
- `GET /minoru/articles/{slug}/meta` returns everything except content
- `GET /minoru/articles/{slug}/content` returns HTML, text, and the resolved theme CSS

Search matches the name and the stored text.

## Components and hooks

```tsx
<MinoruArticleSet type="journal" limit={6} initial={articles} hrefFor={(article) => `/blog/${article.slug}`} />
<MinoruArticleSet initial={articles}>
  {(article) => <a href={`/blog/${article.slug}`}>{article.name}</a>}
</MinoruArticleSet>
<MinoruArticleMeta slug="opening-note" initial={meta} />
<MinoruArticleContent slug="opening-note" initial={content} />
<MinoruArticle slug="opening-note" initial={article} />
```

`MinoruArticleSet` renders each article with its name and description. `hrefFor` turns the name into a link. Pass a function child to render the current article yourself. The child replaces the default markup.

Hooks are `useMinoruArticleSet`, `useMinoruArticle`, `useMinoruArticleMeta`, and `useMinoruArticleContent`. Pass server-loaded JSON as initial data so the first render, including SSR, does not need `window`. Hooks fetch only when initial data is absent.

`MinoruArticle::search()`, `find()`, `related()`, and `sameTags()` return those payloads. See [PHP models, support classes, and facades](php.md).

The example journal passes article payloads from its controllers and enables Inertia SSR. Import `themes/base.css` and `themes/articles.css` in the app stylesheet so article lists pick up the base layout. Article pages also inject the resolved theme CSS from the content payload.
