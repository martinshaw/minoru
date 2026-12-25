<?php

namespace Minoru\Laravel\Commands;

use Illuminate\Console\Command;
use Minoru\Laravel\Models\ArticleTag;

class MakeArticleTagCommand extends Command
{
    protected $signature = 'minoru:make:article-tag {name : Article tag name}';

    protected $description = 'Create an article tag';

    public function handle(): int
    {
        $name = trim((string) $this->argument('name'));

        $tag = ArticleTag::query()->create([
            'name' => $name,
            'slug' => ArticleTag::uniqueSlug($name),
        ]);

        $this->info("Created article tag {$tag->slug}");

        return self::SUCCESS;
    }
}
