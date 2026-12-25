<?php

namespace Minoru\Laravel\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use Minoru\Laravel\Articles\ArticleTypeRegistry;
use Minoru\Laravel\Forms\FormRegistry;
use Minoru\Laravel\Settings\SettingRegistry;

use function Laravel\Prompts\confirm;
use function Laravel\Prompts\select;
use function Laravel\Prompts\text;

class InstallCommand extends Command
{
    protected $signature = 'minoru:install';

    protected $description = 'Install Minoru and configure the Filament panel';

    public function handle(FormRegistry $registry, SettingRegistry $settings, ArticleTypeRegistry $types): int
    {
        $this->callSilent('vendor:publish', ['--tag' => 'minoru-config']);
        $this->callSilent('vendor:publish', ['--tag' => 'minoru-migrations']);

        $path = 'client';
        $auth = 'filament';
        $guard = 'web';
        $loginUrl = '/login';
        $siteName = config('app.name', 'Minoru');

        if (! $this->option('no-interaction') && $this->input->isInteractive()) {
            $path = text('Panel path', default: 'client', required: true);
            $auth = select('Backend authentication UI', [
                'filament' => 'Filament login',
                'application' => 'Application login',
            ], default: 'filament');
            $guard = text('Auth guard', default: 'web', required: true);
            if ($auth === 'application') {
                $loginUrl = text('Application login URL', default: '/login', required: true);
            }
            $siteName = text('Site name', default: (string) $siteName, required: true);
        }

        $this->writeConfig($path, $auth, $guard, $loginUrl, $siteName);

        File::ensureDirectoryExists(app_path('Minoru/Forms'));
        File::ensureDirectoryExists(app_path('Minoru/Settings'));
        File::ensureDirectoryExists(app_path('Minoru/ArticleTypes'));

        $this->call('filament:assets');
        $this->call('migrate', ['--force' => true]);
        $registry->sync();
        $settings->sync();
        $types->sync();
        $this->call('minoru:generate');

        $this->info('Minoru is installed. Open /'.$path.' after creating a panel user.');

        if (! $this->option('no-interaction') && $this->input->isInteractive() && confirm('Create a panel user now?', false)) {
            $this->call('make:filament-user');
        }

        return self::SUCCESS;
    }

    protected function writeConfig(string $path, string $auth, string $guard, string $loginUrl, string $siteName): void
    {
        $configPath = config_path('minoru.php');

        if (! File::exists($configPath)) {
            return;
        }

        $contents = File::get($configPath);
        $contents = preg_replace("/'path' => 'client'/", "'path' => '{$path}'", $contents, 1) ?? $contents;
        $contents = preg_replace("/'auth' => env\('MINORU_PANEL_AUTH', 'filament'\)/", "'auth' => env('MINORU_PANEL_AUTH', '{$auth}')", $contents, 1) ?? $contents;
        $contents = preg_replace("/'auth_guard' => 'web'/", "'auth_guard' => '{$guard}'", $contents, 1) ?? $contents;
        $contents = preg_replace("/'login_url' => '\/login'/", "'login_url' => '{$loginUrl}'", $contents, 1) ?? $contents;
        $contents = preg_replace("/'site_name' => env\('APP_NAME', 'Minoru'\)/", "'site_name' => env('APP_NAME', '{$siteName}')", $contents, 1) ?? $contents;

        File::put($configPath, $contents);
    }
}
