<?php

namespace Minoru\Laravel\Settings;

class SettingManager
{
    public function __construct(
        protected SettingRegistry $registry,
    ) {}

    public function get(string $slug, mixed $fallback = null): mixed
    {
        $definitions = $this->registry->definitions();

        if (! isset($definitions[$slug])) {
            return $fallback;
        }

        return $definitions[$slug]->value();
    }

    public function has(string $slug): bool
    {
        return isset($this->registry->definitions()[$slug]);
    }

    /**
     * @return array<string, mixed>
     */
    public function all(): array
    {
        $values = [];

        foreach ($this->registry->definitions() as $slug => $definition) {
            $values[$slug] = $definition->value();
        }

        return $values;
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function publicSettings(): array
    {
        $settings = [];

        foreach ($this->registry->definitions() as $definition) {
            if ($definition->isPrivate()) {
                continue;
            }

            $settings[] = $definition->toPublicArray();
        }

        return $settings;
    }
}
