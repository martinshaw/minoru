<?php

namespace Minoru\Laravel\Commands;

use Illuminate\Console\Command;
use Minoru\Laravel\Articles\ArticleTypeRegistry;
use Minoru\Laravel\Models\Article;
use Minoru\Laravel\Models\ArticleType;
use Minoru\Laravel\Support\ArticleScaffolder;

class MakeArticleCommand extends Command
{
    protected $signature = 'minoru:make:article {name : Article name} {--type= : Article type slug} {--theme : Scaffold an article theming file}';

    protected $description = 'Create a draft article and scaffold article frontend files';

    public function handle(ArticleScaffolder $scaffolder): int
    {
        $typeSlug = (string) $this->option('type');
        $type = ArticleType::query()->where('slug', $typeSlug)->first();

        if (! $type || ! app(ArticleTypeRegistry::class)->isDiscovered($typeSlug)) {
            $this->error('Pass a discovered article type slug with --type.');

            return self::FAILURE;
        }

        $name = trim((string) $this->argument('name'));
        $scaffolder->scaffoldFrontend();

        $article = Article::query()->create([
            'article_type_id' => $type->id,
            'name' => $name,
            'slug' => Article::uniqueSlug($name),
            'published_at' => null,
            'content' => '',
        ]);

        if ($this->option('theme')) {
            $scaffolder->scaffoldArticleTheme($article);
        }

        $this->call('minoru:generate');
        $this->info("Created draft article {$article->slug}");

        return self::SUCCESS;
    }
}
