<?php

namespace Minoru\Laravel\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Minoru\Laravel\Forms\FormRegistry;
use Minoru\Laravel\Forms\SchemaField;

class GenerateCommand extends Command
{
    protected $signature = 'minoru:generate';

    protected $description = 'Generate TypeScript form types and Inertia hooks';

    public function handle(FormRegistry $registry): int
    {
        $output = config('minoru.frontend.output', resource_path('js/minoru'));
        File::ensureDirectoryExists($output.'/forms');
        File::ensureDirectoryExists($output.'/hooks');
        File::put($output.'/runtime.ts', $this->runtime());

        foreach ($registry->definitions() as $definition) {
            $slug = $definition->name();
            $hook = 'use'.Str::studly(str_replace('-', ' ', $slug)).'Form';
            File::put($output.'/forms/'.$slug.'.ts', $this->formModule($definition->name(), $definition->fields(), $definition->hasFileFields()));
            File::put($output.'/hooks/'.$hook.'.ts', $this->hookModule($slug, $hook, $definition->fields(), $definition->hasFileFields()));
            $this->line("Generated {$hook}");
        }

        File::put($output.'/index.ts', $this->index($registry));

        return self::SUCCESS;
    }

    /**
     * @param  list<SchemaField>  $fields
     */
    protected function formModule(string $name, array $fields, bool $hasFiles): string
    {
        $data = [];
        $stored = [];

        foreach ($fields as $field) {
            $ts = $this->tsType($field, false);
            $storedTs = $this->tsType($field, true);
            $optional = $field->required ? '' : '?';
            $data[] = "  {$field->name}{$optional}: {$ts}";
            $stored[] = "  {$field->name}: {$storedTs}";
        }

        $dataBlock = $data === [] ? '  [key: string]: never' : implode("\n", $data);
        $storedBlock = $stored === [] ? '  [key: string]: never' : implode("\n", $stored);
        $hasFilesLiteral = $hasFiles ? 'true' : 'false';
        $fileImport = $hasFiles
            ? "import type { MinoruStoredFile } from '../runtime'\n\n"
            : '';

        return <<<TS
{$fileImport}export type {$this->typeName($name)}Data = {
{$dataBlock}
}

export type {$this->typeName($name)}Stored = {
{$storedBlock}
}

export type {$this->typeName($name)}Errors = Partial<Record<keyof {$this->typeName($name)}Data, string>>

export const {$this->constName($name)} = {
  name: '{$name}',
  hasFiles: {$hasFilesLiteral},
  endpoints: {
    show: '/minoru/forms/{$name}',
    create: '/minoru/forms/{$name}/responses',
    response: (id: number) => `/minoru/forms/{$name}/responses/\${id}`,
  },
} as const

TS;
    }

    /**
     * @param  list<SchemaField>  $fields
     */
    protected function hookModule(string $slug, string $hook, array $fields, bool $hasFiles): string
    {
        $type = $this->typeName($slug);
        $defaults = [];
        foreach ($fields as $field) {
            $defaults[] = "    {$field->name}: {$this->defaultValue($field)},";
        }
        $defaultBlock = implode("\n", $defaults);

        return <<<TS
import { useForm } from '@inertiajs/react'
import { minoruRequest } from '../runtime'
import type { {$type}Data, {$type}Errors } from '../forms/{$slug}'

const defaults: {$type}Data = {
{$defaultBlock}
}

export function {$hook}(initial: Partial<{$type}Data> = {}) {
  const form = useForm<{$type}Data>({ ...defaults, ...initial })

  return {
    ...form,
    errors: form.errors as {$type}Errors,
    create: (idempotencyKey?: string) =>
      minoruRequest('post', '/minoru/forms/{$slug}/responses', form.data, {
        hasFiles: {$this->bool($hasFiles)},
        idempotencyKey,
        setError: form.setError,
        clearErrors: form.clearErrors,
      }),
    update: (id: number) =>
      minoruRequest('patch', `/minoru/forms/{$slug}/responses/\${id}`, form.data, {
        hasFiles: {$this->bool($hasFiles)},
        setError: form.setError,
        clearErrors: form.clearErrors,
      }),
    destroy: (id: number) =>
      minoruRequest('delete', `/minoru/forms/{$slug}/responses/\${id}`, {}, {
        hasFiles: false,
        clearErrors: form.clearErrors,
      }),
    validate: () =>
      minoruRequest('post', '/minoru/forms/{$slug}/responses', form.data, {
        hasFiles: {$this->bool($hasFiles)},
        precognitive: true,
        setError: form.setError,
        clearErrors: form.clearErrors,
      }),
  }
}

TS;
    }

    protected function runtime(): string
    {
        return <<<'TS'
type RequestOptions = {
  hasFiles: boolean
  idempotencyKey?: string
  precognitive?: boolean
  setError?: (field: string, message: string) => void
  clearErrors?: () => void
}

export type MinoruStoredFile = {
  disk: string
  path: string
  original_name: string
  mime: string | null
  size: number
}

function csrfToken(): string {
  const match = document.cookie.match(/XSRF-TOKEN=([^;]+)/)
  return match ? decodeURIComponent(match[1]) : ''
}

export async function minoruRequest(
  method: 'post' | 'patch' | 'delete',
  url: string,
  data: Record<string, unknown>,
  options: RequestOptions,
) {
  const headers: Record<string, string> = {
    Accept: 'application/json',
    'X-Requested-With': 'XMLHttpRequest',
    'X-XSRF-TOKEN': csrfToken(),
  }

  if (options.precognitive) {
    headers.Precognition = 'true'
  }

  if (options.idempotencyKey) {
    headers['Idempotency-Key'] = options.idempotencyKey
  }

  let body: BodyInit | undefined
  if (method !== 'delete') {
    if (options.hasFiles) {
      const formData = new FormData()
      Object.entries(data).forEach(([key, value]) => {
        if (value instanceof File) {
          formData.append(key, value)
        } else if (Array.isArray(value)) {
          value.forEach((item) => formData.append(`${key}[]`, item instanceof File ? item : String(item)))
        } else if (typeof value === 'boolean') {
          formData.append(key, value ? '1' : '0')
        } else if (value !== null && value !== undefined) {
          formData.append(key, String(value))
        }
      })
      body = formData
    } else {
      headers['Content-Type'] = 'application/json'
      body = JSON.stringify(data)
    }
  }

  const response = await fetch(url, {
    method: method.toUpperCase(),
    headers,
    body,
    credentials: 'same-origin',
  })

  if (response.status === 422) {
    const payload = await response.json()
    const errors = payload.errors ?? {}
    options.clearErrors?.()
    Object.entries(errors).forEach(([field, messages]) => {
      const message = Array.isArray(messages) ? String(messages[0]) : String(messages)
      options.setError?.(field, message)
    })
    return { ok: false, status: 422, errors }
  }

  if (!response.ok) {
    throw new Error(`Minoru request failed with ${response.status}`)
  }

  options.clearErrors?.()

  if (response.status === 204 || options.precognitive) {
    return { ok: true, status: response.status, data: null }
  }

  return { ok: true, status: response.status, data: await response.json() }
}

TS;
    }

    protected function index(FormRegistry $registry): string
    {
        $lines = ["export * from './runtime'"];

        foreach ($registry->definitions() as $definition) {
            $slug = $definition->name();
            $hook = 'use'.Str::studly(str_replace('-', ' ', $slug)).'Form';
            $lines[] = "export * from './forms/{$slug}'";
            $lines[] = "export { {$hook} } from './hooks/{$hook}'";
        }

        return implode("\n", $lines)."\n";
    }

    protected function tsType(SchemaField $field, bool $stored): string
    {
        return match ($field->type) {
            'checkbox', 'toggle' => 'boolean',
            'number' => 'number | null',
            'file' => $stored
                ? ($field->multiple ? 'MinoruStoredFile[]' : 'MinoruStoredFile | null')
                : ($field->multiple ? 'File[]' : 'File | null'),
            default => 'string',
        };
    }

    protected function defaultValue(SchemaField $field): string
    {
        return match ($field->type) {
            'checkbox', 'toggle' => 'false',
            'number', 'file' => 'null',
            default => "''",
        };
    }

    protected function typeName(string $slug): string
    {
        return Str::studly(str_replace('-', ' ', $slug));
    }

    protected function constName(string $slug): string
    {
        return Str::camel(str_replace('-', ' ', $slug)).'Form';
    }

    protected function bool(bool $value): string
    {
        return $value ? 'true' : 'false';
    }
}
