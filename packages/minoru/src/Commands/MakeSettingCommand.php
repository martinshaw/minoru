<?php

namespace Minoru\Laravel\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Minoru\Laravel\Settings\SettingRegistry;

class MakeSettingCommand extends Command
{
    protected $signature = 'minoru:make:setting {name : Studly setting class name}';

    protected $description = 'Scaffold a Minoru setting class';

    public function handle(SettingRegistry $registry): int
    {
        $class = Str::studly($this->argument('name'));
        $namespace = trim((string) config('minoru.settings.discover_namespace'), '\\');
        $directory = config('minoru.settings.discover_in');
        $path = rtrim((string) $directory, '/').'/'.$class.'.php';

        if (File::exists($path)) {
            $this->error("Setting class already exists at {$path}");

            return self::FAILURE;
        }

        File::ensureDirectoryExists($directory);

        $contents = str_replace(
            ['{{ namespace }}', '{{ class }}', '{{ name }}', '{{ slug }}'],
            [$namespace, $class, Str::headline($class), Str::kebab($class)],
            File::get(__DIR__.'/../../resources/stubs/setting.stub.php'),
        );

        File::put($path, $contents);
        $this->info("Created {$path}");

        require_once $path;
        $registry->sync();
        $this->call('minoru:generate');

        return self::SUCCESS;
    }
}
