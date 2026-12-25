<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\Schema;
use Laravel\Fortify\Features;
use Minoru\Laravel\Articles\ArticleTypeRegistry;
use Minoru\Laravel\Forms\FormRegistry;
use Minoru\Laravel\Settings\SettingRegistry;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        if (Schema::hasTable('minoru_forms')) {
            app(FormRegistry::class)->sync();
        }

        if (Schema::hasTable('minoru_settings')) {
            app(SettingRegistry::class)->sync();
        }

        if (Schema::hasTable('minoru_article_types')) {
            app(ArticleTypeRegistry::class)->sync();
        }
    }

    protected function skipUnlessFortifyHas(string $feature, ?string $message = null): void
    {
        if (! Features::enabled($feature)) {
            $this->markTestSkipped($message ?? "Fortify feature [{$feature}] is not enabled.");
        }
    }
}
