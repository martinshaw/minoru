<?php

namespace Minoru\Laravel\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Minoru\Laravel\Forms\FormRegistry;

class MakeFormCommand extends Command
{
    protected $signature = 'minoru:make:form {name : Studly form class name}';

    protected $description = 'Scaffold a Minoru form class and regenerate frontend types';

    public function handle(FormRegistry $registry): int
    {
        $class = Str::studly($this->argument('name'));
        $class = str_ends_with($class, 'Form') ? $class : $class;
        $namespace = trim((string) config('minoru.forms.discover_namespace'), '\\');
        $directory = config('minoru.forms.discover_in');
        $path = rtrim($directory, '/').'/'.$class.'.php';

        if (File::exists($path)) {
            $this->error("Form class already exists at {$path}");

            return self::FAILURE;
        }

        File::ensureDirectoryExists($directory);

        $stub = File::get(__DIR__.'/../../resources/stubs/form.stub.php');
        $contents = str_replace(
            ['{{ namespace }}', '{{ class }}', '{{ name }}', '{{ title }}'],
            [$namespace, $class, Str::kebab($class), Str::headline($class)],
            $stub,
        );

        File::put($path, $contents);
        $this->info("Created {$path}");

        $registry->sync();
        $this->call('minoru:generate');

        return self::SUCCESS;
    }
}
