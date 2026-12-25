<?php

namespace Minoru\Laravel\Support;

use Minoru\Laravel\Events\FormResponseLifecycle;
use Minoru\Laravel\Forms\FormDefinition;
use Minoru\Laravel\Models\FormResponse;

class Lifecycle
{
    public function halt(FormDefinition $definition, FormResponse $response, string $hook): bool
    {
        $result = ($definition->class)::{$hook}($response);

        event(new FormResponseLifecycle($definition->name(), $hook, $response));

        return $result === false;
    }

    public function run(FormDefinition $definition, FormResponse $response, string $hook): void
    {
        ($definition->class)::{$hook}($response);

        event(new FormResponseLifecycle($definition->name(), $hook, $response));
    }
}
