<?php

namespace Minoru\Laravel\Forms;

use Illuminate\Support\Facades\File;
use ReflectionClass;

class FormDiscovery
{
    /**
     * @return list<class-string<Form>>
     */
    public function classes(): array
    {
        $configured = config('minoru.forms.classes');

        if (is_array($configured) && $configured !== []) {
            return array_values(array_filter(
                $configured,
                fn (mixed $class): bool => is_string($class) && is_subclass_of($class, Form::class),
            ));
        }

        $directory = config('minoru.forms.discover_in');
        $namespace = trim((string) config('minoru.forms.discover_namespace'), '\\');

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
                continue;
            }

            $reflection = new ReflectionClass($class);

            if ($reflection->isAbstract() || ! $reflection->isSubclassOf(Form::class)) {
                continue;
            }

            $classes[] = $class;
        }

        sort($classes);

        return $classes;
    }

    public function hasForms(): bool
    {
        return $this->classes() !== [];
    }
}
