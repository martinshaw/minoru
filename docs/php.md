# PHP models, support classes, and facades

Application controllers should load frontend payloads through the facades. The models and support classes remain available when a controller needs the Eloquent record or a lower-level query.

## Models

| Model | Table | Use |
| --- | --- | --- |
| `Minoru\Laravel\Models\Form` | `minoru_forms` | Discovered form record. Route key is `name`. `definition()` returns the form class definition. `responses()` lists stored responses. |
| `Minoru\Laravel\Models\FormResponse` | `minoru_form_responses` | One submission. `data` is an array. `field($name)` reads one value. Soft deleted. |
| `Minoru\Laravel\Models\FormSetting` | `minoru_form_settings` | Client overrides for editable form values. |
| `Minoru\Laravel\Models\ArticleType` | `minoru_article_types` | Article type. `articles()` lists its articles. An empty slug is generated from the name on first save. |
| `Minoru\Laravel\Models\Article` | `minoru_articles` | Article record. `published()` keeps rows with a `published_at` value. `type()`, `author()`, and `tags()` are the relations. Saving stores plain text in `content_text`. |
| `Minoru\Laravel\Models\ArticleTag` | `minoru_article_tags` | Article tag. `articles()` lists tagged articles. |

```php
use Minoru\Laravel\Models\Article;
use Minoru\Laravel\Models\FormResponse;

$drafts = Article::query()->whereNull('published_at')->get();
$published = Article::query()->published()->where('slug', 'opening-note')->first();
$response = FormResponse::query()->find(15);
$email = $response?->field('email');
```

Public pages should not query drafts. The article facades already omit them.

## Support classes used by controllers

| Class | Controller use |
| --- | --- |
| `ArticleQuery` | Builds the published article query. `filtersFrom($request)` reads `search`, `type`, `type_in`, `type_except`, `tag`, `tag_in`, `tag_except`, and `limit`. `published($filters)` eager loads type, author, and tags, newest first, and caps `limit` between 1 and 50. |
| `ArticlePresenter` | Turns an article into the arrays used by the frontend. `meta()` omits content. `content()` returns HTML, text, and theme CSS. `full()` returns both. |
| `ArticleReader` | Facade backend for published article payloads. |
| `FormReader` | Facade backend for form definitions and stored responses. |
| `ResponseWriter` | Creates, updates, and deletes form responses, including files, lifecycle hooks, and mail. |
| `Lifecycle` | Runs a form hook and dispatches `FormResponseLifecycle`. |
| `FormFileStore` | Stores and deletes uploaded form files. |
| `FormMailer` | Forwards a created response by email. |

`ArticleController` reads request filters with `ArticleQuery::filtersFrom()` and returns `MinoruArticle` payloads. `FormResponseController` writes through `ResponseWriter` and runs delete hooks through `Lifecycle`.

```php
use Minoru\Laravel\Support\ArticlePresenter;
use Minoru\Laravel\Support\ArticleQuery;

$query = app(ArticleQuery::class);
$articles = $query->published($query->filtersFrom($request))->get();
$payload = app(ArticlePresenter::class)->meta($articles->first());
```

Prefer the facades in new controllers. Use these classes when the controller needs the query builder or the Eloquent model.

## Facades

`MinoruArticle` and `MinoruForm` are registered as aliases. Import `Minoru\Laravel\Facades\MinoruArticle` and `Minoru\Laravel\Facades\MinoruForm`, or use the aliases after package discovery.

### MinoruArticle

| Method | Result |
| --- | --- |
| `search($filters = [])` | List of published article metadata for `MinoruArticleSet` and `useMinoruArticleSet`. Same filters as `ArticleQuery`. |
| `find($slug)` | Full published article for `MinoruArticle` and `useMinoruArticle`, or null for a missing article or a draft. |
| `findOrFail($slug)` | Full published article, or a 404 model exception. |
| `meta($slug)` | Metadata for `MinoruArticleMeta`, or null. |
| `content($slug)` | HTML, text, and theme CSS for `MinoruArticleContent`, or null. |
| `related($slug, $limit = 3)` | Other published articles of the same type. |
| `sameTags($slug, $limit = 3)` | Other published articles that share a tag. |
| `tags()` | Tag name and slug pairs, ordered by name. |
| `types()` | Type name and slug pairs, ordered by name. |

```php
use Minoru\Laravel\Facades\MinoruArticle;

return [
    'articles' => MinoruArticle::search(['type' => 'journal', 'limit' => 12]),
    'article' => MinoruArticle::findOrFail($slug),
    'related' => MinoruArticle::related($slug),
    'tagged' => MinoruArticle::sameTags($slug),
    'tags' => MinoruArticle::tags(),
];
```

Pass those arrays to the Inertia page as `initial` data. The matching hook fetches only when `initial` is absent.

### MinoruForm

| Method | Result |
| --- | --- |
| `find($slug)` | Frontend definition from `GET /minoru/forms/{form}`, or null. |
| `findOrFail($slug)` | Frontend definition, or 404. |
| `all()` | Every discovered form definition. |
| `search($query)` | Definitions whose slug, name, or title contains the query. An empty query returns every definition. |
| `response($form, $id)` | One stored response as `id`, `form`, `data`, `created_at`, and `updated_at`, or null. |
| `responses($form, $userId = null, $limit = 20)` | Newest responses for one form. Pass a user id to limit the list to that user. |

```php
use Minoru\Laravel\Facades\MinoruForm;

$definition = MinoruForm::findOrFail('studio-contact');
$matches = MinoruForm::search('contact');
$mine = MinoruForm::responses('client-feedback', auth()->id());
```

`useMinoruForm($slug)` submits to the form API. Pass the definition when the page needs the current title, description, or fields, including values a panel user has edited.
