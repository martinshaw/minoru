<?php

namespace Minoru\Laravel\Articles;

use Illuminate\Support\Facades\Schema;
use Minoru\Laravel\Models\ArticleType as ArticleTypeRecord;

class ArticleTypeRegistry
{
    public function __construct(
        protected ArticleTypeDiscovery $discovery,
    ) {}

    public function sync(): void
    {
        if (! Schema::hasTable('minoru_article_types')) {
            return;
        }

        $seen = [];

        foreach ($this->discovery->classes() as $class) {
            $slug = $class::slug();
            $seen[] = $slug;

            ArticleTypeRecord::query()->updateOrCreate(
                ['slug' => $slug],
                [
                    'name' => $class::name(),
                    'theming_file' => $class::themingFile(),
                    'class_name' => $class,
                ],
            );
        }

        $stale = ArticleTypeRecord::query()
            ->whereNotIn('slug', $seen === [] ? [''] : $seen);

        (clone $stale)->whereDoesntHave('articles')->delete();

        $stale->whereHas('articles')->update(['class_name' => null]);
    }

    /**
     * @return list<string>
     */
    public function slugs(): array
    {
        return array_map(
            fn (string $class): string => $class::slug(),
            $this->discovery->classes(),
        );
    }

    public function hasTypes(): bool
    {
        return $this->discovery->hasTypes();
    }

    public function isDiscovered(string $slug): bool
    {
        return in_array($slug, $this->slugs(), true);
    }
}
