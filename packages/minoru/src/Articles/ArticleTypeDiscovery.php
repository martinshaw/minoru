<?php

namespace Minoru\Laravel\Articles;

use Illuminate\Support\Facades\File;
use ReflectionClass;

class ArticleTypeDiscovery
{
    /**
     * @return list<class-string<ArticleType>>
     */
    public function classes(): array
    {
        $configured = config('minoru.articles.types.classes');

        if (is_array($configured) && $configured !== []) {
            return array_values(array_filter(
                $configured,
                fn (mixed $class): bool => is_string($class) && is_subclass_of($class, ArticleType::class),
            ));
        }

        $directory = config('minoru.articles.types.discover_in');
        $namespace = trim((string) config('minoru.articles.types.discover_namespace'), '\\');

        if (! is_string($directory) || ! is_dir($directory)) {
            return [];
        }

        $classes = [];

        foreach (File::allFiles($directory) as $file) {
            if ($file->getExtension() !== 'php') {
                continue;
            }

            $relative = str_replace(['/', '.php'], ['\\', ''], $file->getRelativePathname());
            $class = $namespace.'\\'.$relative;

            if (! class_exists($class)) {
                require_once $file->getPathname();
            }

            if (! class_exists($class)) {
                continue;
            }

            $reflection = new ReflectionClass($class);

            if ($reflection->isAbstract() || ! $reflection->isSubclassOf(ArticleType::class)) {
                continue;
            }

            $classes[] = $class;
        }

        sort($classes);

        return $classes;
    }

    public function hasTypes(): bool
    {
        return $this->classes() !== [];
    }
}
