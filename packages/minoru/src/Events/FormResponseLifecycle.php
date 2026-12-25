<?php

namespace Minoru\Laravel\Events;

use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;
use Minoru\Laravel\Models\FormResponse;

class FormResponseLifecycle
{
    use Dispatchable, SerializesModels;

    public function __construct(
        public string $formName,
        public string $hook,
        public FormResponse $response,
    ) {}
}
