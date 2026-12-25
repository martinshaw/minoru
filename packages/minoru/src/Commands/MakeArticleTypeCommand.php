<?php

namespace Minoru\Laravel\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Str;
use Minoru\Laravel\Models\ArticleType;
use Minoru\Laravel\Support\ArticleScaffolder;

class MakeArticleTypeCommand extends Command
{
    protected $signature = 'minoru:make:article-type {name : Article type name}';

    protected $description = 'Create an article type and scaffold its theming file';

    public function handle(ArticleScaffolder $scaffolder): int
    {
        $name = trim((string) $this->argument('name'));
        $slug = ArticleType::uniqueSlug($name);

        if (ArticleType::query()->where('name', $name)->exists()) {
            $this->error("An article type named {$name} already exists.");

            return self::FAILURE;
        }

        $type = ArticleType::query()->create([
            'name' => $name,
            'slug' => $slug !== '' ? $slug : Str::slug($name),
        ]);

        $path = $scaffolder->scaffoldTypeTheme($type);
        $this->call('minoru:generate');
        $this->info("Created article type {$type->slug} with theme {$path}");

        return self::SUCCESS;
    }
}
