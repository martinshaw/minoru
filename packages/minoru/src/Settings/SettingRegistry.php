<?php

namespace Minoru\Laravel\Settings;

use Illuminate\Support\Facades\Schema;
use Minoru\Laravel\Models\SettingRecord;
use Minoru\Laravel\Models\SettingValue;

class SettingRegistry
{
    /** @var array<string, SettingDefinition>|null */
    protected ?array $definitions = null;

    public function __construct(
        protected SettingDiscovery $discovery,
    ) {}

    public function sync(): void
    {
        if (! Schema::hasTable('minoru_settings')) {
            return;
        }

        $seen = [];

        foreach ($this->discovery->classes() as $class) {
            $definition = SettingDefinition::forClass($class);
            $seen[] = $definition->slug();

            SettingRecord::query()->updateOrCreate(
                ['slug' => $definition->slug()],
                ['class_name' => $class],
            );
        }

        if ($seen === []) {
            SettingRecord::query()->delete();
            if (Schema::hasTable('minoru_setting_values')) {
                SettingValue::query()->delete();
            }
            $this->definitions = null;

            return;
        }

        SettingRecord::query()->whereNotIn('slug', $seen)->delete();
        SettingValue::query()->whereNotIn('slug', $seen)->delete();
        $this->definitions = null;
    }

    /**
     * @return array<string, SettingDefinition>
     */
    public function definitions(): array
    {
        if ($this->definitions !== null) {
            return $this->definitions;
        }

        $definitions = [];

        foreach ($this->discovery->classes() as $class) {
            $definition = SettingDefinition::forClass($class);
            $definitions[$definition->slug()] = $definition;
        }

        return $this->definitions = $definitions;
    }

    public function definition(string $slug): SettingDefinition
    {
        $definitions = $this->definitions();

        if (! isset($definitions[$slug])) {
            abort(404, 'Setting not found.');
        }

        return $definitions[$slug];
    }

    public function hasSettings(): bool
    {
        return $this->discovery->hasSettings();
    }
}
