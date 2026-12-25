<?php

namespace Minoru\Laravel\Commands;

use Illuminate\Console\Command;
use Minoru\Laravel\Articles\ArticleTypeRegistry;
use Minoru\Laravel\Forms\FormRegistry;
use Minoru\Laravel\Settings\SettingRegistry;

class DiscoverCommand extends Command
{
    protected $signature = 'minoru:discover';

    protected $description = 'Discover Minoru form, setting, and article type classes';

    public function handle(FormRegistry $forms, SettingRegistry $settings, ArticleTypeRegistry $types): int
    {
        $forms->sync();
        $settings->sync();
        $types->sync();
        $this->info('Discovered '.count($forms->definitions()).' form(s), '.count($settings->definitions()).' setting(s), and '.count($types->slugs()).' article type(s).');

        return self::SUCCESS;
    }
}
