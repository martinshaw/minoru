<?php

namespace Minoru\Laravel\Commands;

use Illuminate\Console\Command;
use Minoru\Laravel\Forms\FormRegistry;

class InfoCommand extends Command
{
    protected $signature = 'minoru:info';

    protected $description = 'Show Minoru configuration and discovered forms';

    public function handle(FormRegistry $registry): int
    {
        $this->info('Minoru');
        $this->line('Panel path: /'.config('minoru.panel.path'));
        $this->line('Panel auth: '.config('minoru.panel.auth'));
        $this->newLine();

        foreach ($registry->definitions() as $definition) {
            $this->line("- {$definition->slug()} ({$definition->class})");
        }

        if ($registry->definitions() === []) {
            $this->line('No forms discovered.');
        }

        return self::SUCCESS;
    }
}
