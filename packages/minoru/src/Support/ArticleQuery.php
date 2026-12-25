<?php

namespace Minoru\Laravel\Support;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Minoru\Laravel\Models\Article;

class ArticleQuery
{
    /**
     * @param  array<string, mixed>  $filters
     * @return Builder<Article>
     */
    public function published(array $filters = []): Builder
    {
        $query = Article::query()
            ->published()
            ->with(['type', 'author', 'tags'])
            ->orderByDesc('published_at')
            ->orderByDesc('id');

        $search = trim((string) ($filters['search'] ?? ''));

        if ($search !== '') {
            $query->where(function (Builder $inner) use ($search): void {
                $inner->where('name', 'like', '%'.$search.'%')
                    ->orWhere('content_text', 'like', '%'.$search.'%');
            });
        }

        $this->applySlugFilter($query, 'type', $filters['type'] ?? null, $filters['type_in'] ?? null, $filters['type_except'] ?? null);
        $this->applySlugFilter($query, 'tags', $filters['tag'] ?? null, $filters['tag_in'] ?? null, $filters['tag_except'] ?? null);

        $limit = (int) ($filters['limit'] ?? 12);
        $query->limit(max(1, min($limit, 50)));

        return $query;
    }

    /**
     * @return array<string, mixed>
     */
    public function filtersFrom(Request $request): array
    {
        return [
            'search' => $request->query('search'),
            'type' => $request->query('type'),
            'type_in' => $request->query('type_in'),
            'type_except' => $request->query('type_except'),
            'tag' => $request->query('tag'),
            'tag_in' => $request->query('tag_in'),
            'tag_except' => $request->query('tag_except'),
            'limit' => $request->query('limit', 12),
        ];
    }

    /**
     * @param  Builder<Article>  $query
     */
    protected function applySlugFilter(Builder $query, string $relation, mixed $equal, mixed $in, mixed $except): void
    {
        $equalSlug = $this->one($equal);
        $inSlugs = $this->many($in);
        $exceptSlugs = $this->many($except);

        if ($equalSlug !== null) {
            $query->whereHas($relation, fn (Builder $related) => $related->where('slug', $equalSlug));
        }

        if ($inSlugs !== []) {
            $query->whereHas($relation, fn (Builder $related) => $related->whereIn('slug', $inSlugs));
        }

        if ($exceptSlugs !== []) {
            $query->whereDoesntHave($relation, fn (Builder $related) => $related->whereIn('slug', $exceptSlugs));
        }
    }

    protected function one(mixed $value): ?string
    {
        if (is_array($value)) {
            $value = $value[0] ?? null;
        }

        $value = trim((string) $value);

        return $value === '' ? null : $value;
    }

    /**
     * @return list<string>
     */
    protected function many(mixed $value): array
    {
        if ($value === null || $value === '') {
            return [];
        }

        $items = is_array($value) ? $value : explode(',', (string) $value);

        return array_values(array_filter(array_map(fn ($item) => trim((string) $item), $items)));
    }
}
