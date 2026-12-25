<?php

namespace Minoru\Laravel\Support;

use Illuminate\Support\Facades\File;
use Minoru\Laravel\Models\Article;

class ArticleTheme
{
    public static function outputPath(): string
    {
        return rtrim((string) config('minoru.frontend.output', resource_path('js/minoru')), '/');
    }

    public static function baseStylesheet(): string
    {
        return __DIR__.'/../../resources/css/article.css';
    }

    /**
     * @return list<string>
     */
    public static function stylesFor(?Article $article): array
    {
        $styles = [];

        foreach (self::pathsFor($article) as $path) {
            if (is_string($path) && File::exists($path)) {
                $styles[] = File::get($path);
            }
        }

        return $styles;
    }

    /**
     * @return list<string|null>
     */
    public static function pathsFor(?Article $article): array
    {
        $output = self::outputPath();

        $paths = [
            self::baseStylesheet(),
            $output.'/themes/articles.css',
        ];

        if ($article?->type?->theming_file) {
            $paths[] = self::resolve($article->type->theming_file);
        }

        if ($article?->theming_file) {
            $paths[] = self::resolve($article->theming_file);
        }

        return $paths;
    }

    public static function resolve(string $path): string
    {
        if (str_starts_with($path, '/')) {
            return $path;
        }

        return self::outputPath().'/'.ltrim($path, '/');
    }

    public static function relative(string $absolute): string
    {
        $output = self::outputPath().'/';

        return str_starts_with($absolute, $output)
            ? substr($absolute, strlen($output))
            : $absolute;
    }
}
