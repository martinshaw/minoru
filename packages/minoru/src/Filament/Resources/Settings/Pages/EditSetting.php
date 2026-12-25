<?php

namespace Minoru\Laravel\Filament\Resources\Settings\Pages;

use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;
use Minoru\Laravel\Filament\Resources\Settings\SettingResource;
use Minoru\Laravel\Models\SettingRecord;

class EditSetting extends EditRecord
{
    protected static string $resource = SettingResource::class;

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeFill(array $data): array
    {
        /** @var SettingRecord $record */
        $record = $this->getRecord();
        $definition = $record->definition();
        $value = $definition->value();

        return [
            'name' => $definition->name(),
            'slug' => $definition->slug(),
            'type' => $definition->type(),
            'description' => $definition->description(),
            'value_string' => is_scalar($value) ? (string) $value : '',
            'value_boolean' => (bool) $value,
            'value_json' => is_string($value) ? $value : (string) json_encode($value, JSON_PRETTY_PRINT),
            'is_private' => $definition->isPrivate(),
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     */
    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        /** @var SettingRecord $record */
        $definition = $record->definition();
        $value = match ($definition->type()) {
            'boolean' => (bool) ($data['value_boolean'] ?? false),
            'json' => json_decode((string) ($data['value_json'] ?? 'null'), true),
            default => $data['value_string'] ?? '',
        };

        $definition->saveOverride($value, (bool) ($data['is_private'] ?? true));

        return $record;
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}
