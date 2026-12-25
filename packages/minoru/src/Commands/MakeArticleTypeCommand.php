<?php

namespace Minoru\Laravel\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Minoru\Laravel\Articles\ArticleTypeRegistry;
use Minoru\Laravel\Models\ArticleType;
use Minoru\Laravel\Support\ArticleScaffolder;

class MakeArticleTypeCommand extends Command
{
    protected $signature = 'minoru:make:article-type {name : Article type name}';

    protected $description = 'Scaffold an article type class and its theming file';

    public function handle(ArticleTypeRegistry $registry, ArticleScaffolder $scaffolder): int
    {
        $name = trim((string) $this->argument('name'));
        $class = Str::studly($name);
        $slug = Str::slug($name) ?: 'type';
        $namespace = trim((string) config('minoru.articles.types.discover_namespace'), '\\');
        $directory = config('minoru.articles.types.discover_in');
        $path = rtrim((string) $directory, '/').'/'.$class.'.php';

        if (File::exists($path)) {
            $this->error("Article type class already exists at {$path}");

            return self::FAILURE;
        }

        File::ensureDirectoryExists($directory);

        File::put($path, str_replace(
            ['{{ namespace }}', '{{ class }}', '{{ name }}', '{{ slug }}'],
            [$namespace, $class, $name, $slug],
            File::get(__DIR__.'/../../resources/stubs/article-type.stub.php'),
        ));

        require_once $path;
        $registry->sync();

        $type = ArticleType::query()->where('slug', $slug)->first();

        if (! $type) {
            $this->error("Article type {$slug} was not discovered after writing {$path}");

            return self::FAILURE;
        }

        $theme = $scaffolder->scaffoldTypeTheme($type);
        $this->info("Created article type {$slug} with theme {$theme}");

        $this->call('minoru:generate');

        return self::SUCCESS;
    }
}
