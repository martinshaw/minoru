<?php

namespace Minoru\Laravel\Support;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Minoru\Laravel\Forms\FormDefinition;
use Minoru\Laravel\Models\FormResponse;

class FormFileStore
{
    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public function storeIncoming(FormDefinition $definition, array $data, ?FormResponse $existing = null): array
    {
        foreach ($definition->fields() as $field) {
            if (! $field->isFile()) {
                continue;
            }

            $incoming = $data[$field->name] ?? null;

            if ($incoming instanceof UploadedFile) {
                if ($existing) {
                    $this->deleteValue($existing->field($field->name));
                }

                $data[$field->name] = $this->storeFile($definition->slug(), $incoming);

                continue;
            }

            if (is_array($incoming) && $field->multiple) {
                $stored = [];
                foreach ($incoming as $file) {
                    if ($file instanceof UploadedFile) {
                        $stored[] = $this->storeFile($definition->slug(), $file);
                    }
                }
                if ($existing) {
                    $this->deleteValue($existing->field($field->name));
                }
                $data[$field->name] = $stored;

                continue;
            }

            if ($existing && ! array_key_exists($field->name, $data)) {
                $data[$field->name] = $existing->field($field->name);
            }
        }

        return $data;
    }

    public function deleteResponseFiles(FormDefinition $definition, FormResponse $response): void
    {
        foreach ($definition->fields() as $field) {
            if ($field->isFile()) {
                $this->deleteValue($response->field($field->name));
            }
        }
    }

    /**
     * @return array{disk: string, path: string, original_name: string, mime: string|null, size: int}
     */
    protected function storeFile(string $formName, UploadedFile $file): array
    {
        $disk = (string) config('minoru.forms.disk', 'local');
        $directory = 'minoru/forms/'.$formName.'/'.Str::uuid();
        $path = $file->store($directory, $disk);

        return [
            'disk' => $disk,
            'path' => $path,
            'original_name' => $file->getClientOriginalName(),
            'mime' => $file->getClientMimeType(),
            'size' => $file->getSize() ?: 0,
        ];
    }

    protected function deleteValue(mixed $value): void
    {
        if (! is_array($value)) {
            return;
        }

        if (isset($value['path'], $value['disk'])) {
            Storage::disk($value['disk'])->delete($value['path']);

            return;
        }

        foreach ($value as $item) {
            $this->deleteValue($item);
        }
    }
}
