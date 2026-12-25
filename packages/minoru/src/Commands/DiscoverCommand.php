<?php

namespace Minoru\Laravel\Commands;

use Illuminate\Console\Command;
use Minoru\Laravel\Forms\FormRegistry;

class DiscoverCommand extends Command
{
    protected $signature = 'minoru:discover';

    protected $description = 'Discover Minoru form classes and sync the forms table';

    public function handle(FormRegistry $registry): int
    {
        $registry->sync();
        $this->info('Discovered '.count($registry->definitions()).' form(s).');

        return self::SUCCESS;
    }
}
