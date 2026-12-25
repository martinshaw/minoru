<?php

namespace Minoru\Laravel;

use Illuminate\Foundation\AliasLoader;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\ServiceProvider;
use Minoru\Laravel\Articles\ArticleTypeDiscovery;
use Minoru\Laravel\Articles\ArticleTypeRegistry;
use Minoru\Laravel\Commands\DiscoverCommand;
use Minoru\Laravel\Commands\GenerateCommand;
use Minoru\Laravel\Commands\InfoCommand;
use Minoru\Laravel\Commands\InstallCommand;
use Minoru\Laravel\Commands\MakeArticleCommand;
use Minoru\Laravel\Commands\MakeArticleTagCommand;
use Minoru\Laravel\Commands\MakeArticleTypeCommand;
use Minoru\Laravel\Commands\MakeFormCommand;
use Minoru\Laravel\Commands\MakeSettingCommand;
use Minoru\Laravel\Facades\MinoruArticle;
use Minoru\Laravel\Facades\MinoruForm;
use Minoru\Laravel\Facades\MinoruSetting;
use Minoru\Laravel\Forms\FormDiscovery;
use Minoru\Laravel\Forms\FormRegistry;
use Minoru\Laravel\Forms\SchemaInspector;
use Minoru\Laravel\Settings\SettingDiscovery;
use Minoru\Laravel\Settings\SettingManager;
use Minoru\Laravel\Settings\SettingRegistry;
use Minoru\Laravel\Support\ArticlePresenter;
use Minoru\Laravel\Support\ArticleQuery;
use Minoru\Laravel\Support\ArticleReader;
use Minoru\Laravel\Support\ArticleScaffolder;
use Minoru\Laravel\Support\ArticleSeoGenerator;
use Minoru\Laravel\Support\FormFileStore;
use Minoru\Laravel\Support\FormMailer;
use Minoru\Laravel\Support\FormReader;
use Minoru\Laravel\Support\Lifecycle;
use Minoru\Laravel\Support\ResponseWriter;

class MinoruServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/minoru.php', 'minoru');

        $this->app->singleton(FormDiscovery::class);
        $this->app->singleton(SchemaInspector::class);
        $this->app->singleton(FormRegistry::class);
        $this->app->singleton(Lifecycle::class);
        $this->app->singleton(FormFileStore::class);
        $this->app->singleton(FormMailer::class);
        $this->app->singleton(ResponseWriter::class);
        $this->app->singleton(ArticleQuery::class);
        $this->app->singleton(ArticlePresenter::class);
        $this->app->singleton(ArticleReader::class);
        $this->app->singleton(FormReader::class);
        $this->app->singleton(ArticleScaffolder::class);
        $this->app->singleton(ArticleSeoGenerator::class);
        $this->app->singleton(SettingDiscovery::class);
        $this->app->singleton(SettingRegistry::class);
        $this->app->singleton(SettingManager::class);
        $this->app->singleton(ArticleTypeDiscovery::class);
        $this->app->singleton(ArticleTypeRegistry::class);

        $aliases = AliasLoader::getInstance();
        $aliases->alias('MinoruArticle', MinoruArticle::class);
        $aliases->alias('MinoruForm', MinoruForm::class);
        $aliases->alias('MinoruSetting', MinoruSetting::class);
    }

    public function boot(): void
    {
        $this->loadViewsFrom(__DIR__.'/../resources/views', 'minoru');
        $this->loadMigrationsFrom(__DIR__.'/../database/migrations');
        $this->loadRoutesFrom(__DIR__.'/../routes/minoru.php');

        $this->publishes([
            __DIR__.'/../config/minoru.php' => config_path('minoru.php'),
        ], 'minoru-config');

        $this->publishes([
            __DIR__.'/../resources/views' => resource_path('views/vendor/minoru'),
        ], 'minoru-views');

        $this->publishes([
            __DIR__.'/../database/migrations' => database_path('migrations'),
        ], 'minoru-migrations');

        if ($this->app->runningInConsole()) {
            $this->commands([
                InstallCommand::class,
                MakeFormCommand::class,
                MakeSettingCommand::class,
                MakeArticleTypeCommand::class,
                MakeArticleCommand::class,
                MakeArticleTagCommand::class,
                GenerateCommand::class,
                DiscoverCommand::class,
                InfoCommand::class,
            ]);
        }

        try {
            if ($this->app->bound('db') && Schema::hasTable('minoru_forms')) {
                $this->app->make(FormRegistry::class)->sync();
            }

            if ($this->app->bound('db') && Schema::hasTable('minoru_settings')) {
                $this->app->make(SettingRegistry::class)->sync();
            }

            if ($this->app->bound('db') && Schema::hasTable('minoru_article_types')) {
                $this->app->make(ArticleTypeRegistry::class)->sync();
            }
        } catch (\Throwable) {
            // Database may not be ready during install.
        }
    }
}
