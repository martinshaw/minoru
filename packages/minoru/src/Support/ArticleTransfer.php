<?php

namespace Minoru\Laravel\Support;

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Minoru\Laravel\Articles\ArticleTypeRegistry;
use Minoru\Laravel\Models\Article;
use Minoru\Laravel\Models\ArticleTag;
use Minoru\Laravel\Models\ArticleType;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ArticleTransfer
{
    public function download(): StreamedResponse
    {
        $filename = 'articles-'.now()->format('Y-m-d').'.json';

        return response()->streamDownload(function (): void {
            echo json_encode($this->payload(), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        }, $filename, [
            'Content-Type' => 'application/json; charset=UTF-8',
        ]);
    }

    /**
     * @return array{version: int, articles: list<array<string, mixed>>}
     */
    public function payload(): array
    {
        $articles = Article::query()
            ->with(['type', 'tags', 'author'])
            ->orderBy('id')
            ->get()
            ->map(fn (Article $article): array => $this->exportArticle($article))
            ->values()
            ->all();

        return [
            'version' => 1,
            'articles' => $articles,
        ];
    }

    /**
     * @return array{created: int, updated: int, skipped: int, failed: int}
     */
    public function import(string $json, bool $overwrite): array
    {
        $decoded = json_decode($json, true);

        if (! is_array($decoded) || ! isset($decoded['articles']) || ! is_array($decoded['articles'])) {
            throw new \InvalidArgumentException('The import file must be a JSON object with an articles list.');
        }

        $result = [
            'created' => 0,
            'updated' => 0,
            'skipped' => 0,
            'failed' => 0,
        ];

        foreach ($decoded['articles'] as $row) {
            if (! is_array($row)) {
                $result['failed']++;

                continue;
            }

            $outcome = $this->importArticle($row, $overwrite);
            $result[$outcome]++;
        }

        return $result;
    }

    /**
     * @return array<string, mixed>
     */
    protected function exportArticle(Article $article): array
    {
        return [
            'uuid' => $article->uuid,
            'name' => $article->name,
            'slug' => $article->slug,
            'type' => [
                'name' => $article->type?->name,
                'slug' => $article->type?->slug,
            ],
            'tags' => $article->tags
                ->map(fn (ArticleTag $tag): array => [
                    'name' => $tag->name,
                    'slug' => $tag->slug,
                ])
                ->values()
                ->all(),
            'author_email' => $article->author?->email,
            'published_at' => optional($article->published_at)?->toIso8601String(),
            'theming_file' => $article->theming_file,
            'seo' => $article->seo,
            'content' => $article->content,
            'html_source' => (bool) $article->html_source,
        ];
    }

    /**
     * @param  array<string, mixed>  $row
     * @return 'created'|'updated'|'skipped'|'failed'
     */
    protected function importArticle(array $row, bool $overwrite): string
    {
        $uuid = is_string($row['uuid'] ?? null) ? $row['uuid'] : '';
        $name = trim((string) ($row['name'] ?? ''));
        $typeSlug = trim((string) data_get($row, 'type.slug', ''));

        if (! Str::isUuid($uuid) || $name === '' || $typeSlug === '') {
            return 'failed';
        }

        $existing = Article::query()->where('uuid', $uuid)->first();

        if ($existing && ! $overwrite) {
            return 'skipped';
        }

        $slug = trim((string) ($row['slug'] ?? ''));

        if ($slug !== '' && $this->slugTaken($slug, $existing?->id)) {
            return 'failed';
        }

        return DB::transaction(function () use ($row, $existing, $uuid, $name, $slug, $typeSlug): string {
            $type = ArticleType::query()->where('slug', $typeSlug)->first();

            if (! $type || ! app(ArticleTypeRegistry::class)->isDiscovered($typeSlug)) {
                return 'failed';
            }

            $attributes = [
                'article_type_id' => $type->id,
                'name' => $name,
                'slug' => $slug,
                'published_at' => $this->publishedAt($row['published_at'] ?? null),
                'theming_file' => $this->nullableString($row['theming_file'] ?? null),
                'author_id' => $this->authorId($row['author_email'] ?? null),
                'seo' => is_array($row['seo'] ?? null) ? $row['seo'] : null,
                'content' => is_string($row['content'] ?? null) ? $row['content'] : null,
                'html_source' => (bool) ($row['html_source'] ?? false),
            ];

            if ($existing) {
                $existing->forceFill($attributes)->save();
                $existing->tags()->sync($this->tagIds($row['tags'] ?? []));

                return 'updated';
            }

            $article = new Article;
            $article->forceFill(['uuid' => $uuid, ...$attributes])->save();
            $article->tags()->sync($this->tagIds($row['tags'] ?? []));

            return 'created';
        });
    }

    protected function slugTaken(string $slug, mixed $ignoreId): bool
    {
        return Article::query()
            ->where('slug', $slug)
            ->when($ignoreId, fn ($query) => $query->whereKeyNot($ignoreId))
            ->exists();
    }

    protected function publishedAt(mixed $value): ?Carbon
    {
        if (! is_string($value) || trim($value) === '') {
            return null;
        }

        return Carbon::parse($value);
    }

    protected function nullableString(mixed $value): ?string
    {
        if (! is_string($value)) {
            return null;
        }

        $value = trim($value);

        return $value === '' ? null : $value;
    }

    protected function authorId(mixed $email): mixed
    {
        if (! is_string($email) || trim($email) === '') {
            return null;
        }

        $model = config('auth.providers.users.model');

        if (! is_string($model) || ! class_exists($model)) {
            return null;
        }

        return $model::query()->where('email', $email)->value('id');
    }

    /**
     * @return list<int>
     */
    protected function tagIds(mixed $tags): array
    {
        if (! is_array($tags)) {
            return [];
        }

        $ids = [];

        foreach ($tags as $tag) {
            if (! is_array($tag)) {
                continue;
            }

            $slug = trim((string) ($tag['slug'] ?? ''));
            $name = trim((string) ($tag['name'] ?? ''));

            if ($slug === '') {
                continue;
            }

            $ids[] = ArticleTag::query()->firstOrCreate(
                ['slug' => $slug],
                ['name' => $name !== '' ? $name : $slug],
            )->id;
        }

        return $ids;
    }
}
