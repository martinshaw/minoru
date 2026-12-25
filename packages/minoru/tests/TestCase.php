<?php

namespace Minoru\Laravel\Tests;

use BladeUI\Heroicons\BladeHeroiconsServiceProvider;
use BladeUI\Icons\BladeIconsServiceProvider;
use Filament\Actions\ActionsServiceProvider;
use Filament\FilamentServiceProvider;
use Filament\Forms\FormsServiceProvider;
use Filament\Infolists\InfolistsServiceProvider;
use Filament\Notifications\NotificationsServiceProvider;
use Filament\QueryBuilder\QueryBuilderServiceProvider;
use Filament\Schemas\SchemasServiceProvider;
use Filament\Support\SupportServiceProvider;
use Filament\Tables\TablesServiceProvider;
use Filament\Widgets\WidgetsServiceProvider;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Laravel\Ai\AiServiceProvider;
use Livewire\LivewireServiceProvider;
use Minoru\Laravel\Articles\ArticleTypeRegistry;
use Minoru\Laravel\Filament\MinoruPanelProvider;
use Minoru\Laravel\Forms\FormRegistry;
use Minoru\Laravel\MinoruServiceProvider;
use Minoru\Laravel\Settings\SettingRegistry;
use Minoru\Laravel\Tests\Fixtures\ArticleTypes\JournalType;
use Minoru\Laravel\Tests\Fixtures\ArticleTypes\StudioNotesType;
use Minoru\Laravel\Tests\Fixtures\Forms\CareerApplicationForm;
use Minoru\Laravel\Tests\Fixtures\Forms\ContactForm;
use Minoru\Laravel\Tests\Fixtures\Forms\GuardedForm;
use Minoru\Laravel\Tests\Fixtures\Settings\PublicTaglineSetting;
use Minoru\Laravel\Tests\Fixtures\Settings\SiteNameSetting;
use Minoru\Laravel\Tests\Fixtures\User;
use Orchestra\Testbench\TestCase as Orchestra;

abstract class TestCase extends Orchestra
{
    protected function getPackageProviders($app): array
    {
        return [
            LivewireServiceProvider::class,
            BladeIconsServiceProvider::class,
            BladeHeroiconsServiceProvider::class,
            SupportServiceProvider::class,
            ActionsServiceProvider::class,
            FormsServiceProvider::class,
            InfolistsServiceProvider::class,
            NotificationsServiceProvider::class,
            QueryBuilderServiceProvider::class,
            SchemasServiceProvider::class,
            TablesServiceProvider::class,
            WidgetsServiceProvider::class,
            FilamentServiceProvider::class,
            AiServiceProvider::class,
            MinoruServiceProvider::class,
            MinoruPanelProvider::class,
        ];
    }

    protected function defineEnvironment($app): void
    {
        $app['config']->set('app.key', 'base64:'.base64_encode(random_bytes(32)));
        $app['config']->set('database.default', 'testing');
        $app['config']->set('database.connections.testing', [
            'driver' => 'sqlite',
            'database' => ':memory:',
            'prefix' => '',
        ]);
        $app['config']->set('auth.providers.users.model', User::class);
        $app['config']->set('minoru.forms.classes', [
            ContactForm::class,
            CareerApplicationForm::class,
            GuardedForm::class,
        ]);
        $app['config']->set('minoru.settings.classes', [
            SiteNameSetting::class,
            PublicTaglineSetting::class,
        ]);
        $app['config']->set('minoru.articles.types.classes', [
            JournalType::class,
            StudioNotesType::class,
        ]);
        $app['config']->set('minoru.settings.discover_in', sys_get_temp_dir().'/minoru-settings');
        $app['config']->set('minoru.articles.types.discover_in', sys_get_temp_dir().'/minoru-article-types');
        $app['config']->set('minoru.forms.mail.queue', false);
        $app['config']->set('minoru.forms.mail.to', 'studio@example.test');
        $app['config']->set('minoru.forms.mail.from', 'forms@example.test');
        $app['config']->set('minoru.forms.mail.from_name', 'Example Forms');
        $app['config']->set('mail.from.address', 'hello@example.test');
        $app['config']->set('mail.from.name', 'Example');
        $app['config']->set('minoru.frontend.output', sys_get_temp_dir().'/minoru-frontend');
        $app['config']->set('filesystems.disks.local.root', sys_get_temp_dir().'/minoru-storage');
    }

    protected function defineDatabaseMigrations(): void
    {
        $this->loadMigrationsFrom(__DIR__.'/../database/migrations');

        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('email')->unique();
            $table->string('password');
            $table->boolean('panel')->default(false);
            $table->timestamps();
        });

        Schema::create('password_reset_tokens', function (Blueprint $table) {
            $table->string('email')->primary();
            $table->string('token');
            $table->timestamp('created_at')->nullable();
        });
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this->app->make(FormRegistry::class)->sync();
        $this->app->make(SettingRegistry::class)->sync();
        $this->app->make(ArticleTypeRegistry::class)->sync();
    }
}
