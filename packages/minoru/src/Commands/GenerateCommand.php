<?php

namespace Minoru\Laravel\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Minoru\Laravel\Forms\FormRegistry;
use Minoru\Laravel\Forms\SchemaField;
use Minoru\Laravel\Settings\SettingRegistry;
use Minoru\Laravel\Support\ArticleScaffolder;

class GenerateCommand extends Command
{
    protected $signature = 'minoru:generate';

    protected $description = 'Generate TypeScript form types, the form hook, and the setting hook';

    public function handle(FormRegistry $registry, SettingRegistry $settings, ArticleScaffolder $articles): int
    {
        $output = config('minoru.frontend.output', resource_path('js/minoru'));
        File::ensureDirectoryExists($output.'/forms');
        File::ensureDirectoryExists($output.'/hooks');
        File::put($output.'/runtime.ts', $this->runtime());

        foreach (File::glob($output.'/hooks/use*Form.ts') ?: [] as $hookFile) {
            if (basename($hookFile) !== 'useMinoruForm.ts') {
                File::delete($hookFile);
            }
        }

        foreach ($registry->definitions() as $definition) {
            $slug = $definition->slug();
            File::put($output.'/forms/'.$slug.'.ts', $this->formModule($definition->slug(), $definition->fields(), $definition->hasFileFields()));
            $this->line("Generated {$slug}");
        }

        File::put($output.'/hooks/useMinoruForm.ts', $this->formHook($registry));
        $this->line('Generated useMinoruForm');

        File::put($output.'/hooks/useMinoruSetting.ts', $this->settingHook($settings));
        $this->line('Generated useMinoruSetting');

        if ($articles->frontendExists()) {
            $articles->scaffoldFrontend(overwriteHelpers: true);
            $this->line('Refreshed article frontend helpers');
        }

        File::put($output.'/index.ts', $this->index($registry, $articles->frontendExists()));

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
  slug: '{$name}',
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

    protected function formHook(FormRegistry $registry): string
    {
        $imports = ["import { useForm } from '@inertiajs/react'", "import { minoruRequest } from '../runtime'"];
        $dataMap = [];
        $errorMap = [];
        $overloads = [];
        $branches = [];

        foreach ($registry->definitions() as $definition) {
            $slug = $definition->slug();
            $type = $this->typeName($slug);
            $imports[] = "import type { {$type}Data, {$type}Errors } from '../forms/{$slug}'";
            $dataMap[] = "  '{$slug}': {$type}Data";
            $errorMap[] = "  '{$slug}': {$type}Errors";
            $overloads[] = "export function useMinoruForm(slug: '{$slug}', initial?: Partial<{$type}Data>): MinoruFormHook<{$type}Data, {$type}Errors>";
            $fields = [];
            foreach ($definition->fields() as $field) {
                $fields[] = "      {$field->name}: {$this->defaultValue($field)},";
            }
            $branches[] = "  if (slug === '{$slug}') {\n    return bindForm('{$slug}', useForm<{$type}Data>({\n".implode("\n", $fields)."\n      ...(initial as Partial<{$type}Data>),\n    }), ".$this->bool($definition->hasFileFields()).") as unknown as MinoruFormHook<MinoruFormData[Slug], MinoruFormErrors[Slug]>\n  }";
        }

        $importBlock = implode("\n", $imports);
        $dataBlock = $dataMap === [] ? '  [slug: string]: Record<string, never>' : implode("\n", $dataMap);
        $errorBlock = $errorMap === [] ? '  [slug: string]: Record<string, never>' : implode("\n", $errorMap);
        $overloadBlock = implode("\n", $overloads);
        $branchBlock = implode("\n\n", $branches);

        return <<<TS
{$importBlock}

export type MinoruFormData = {
{$dataBlock}
}

export type MinoruFormErrors = {
{$errorBlock}
}

export type MinoruFormSlug = keyof MinoruFormData

type MinoruFormHook<Data, Errors> = {
  data: Data
  errors: Errors
  setData: {
    (key: keyof Data & string, value: Data[keyof Data]): void
    (data: Partial<Data>): void
  }
  reset: () => void
  clearErrors: () => void
  setError: (field: string, message: string) => void
  create: (idempotencyKey?: string) => ReturnType<typeof minoruRequest>
  update: (id: number) => ReturnType<typeof minoruRequest>
  destroy: (id: number) => ReturnType<typeof minoruRequest>
  validate: () => ReturnType<typeof minoruRequest>
}

function bindForm<Data>(slug: string, form: { data: Data, errors: unknown, setData: unknown, reset: () => void, clearErrors: () => void, setError: (field: string, message: string) => void }, files: boolean): MinoruFormHook<Data, Partial<Record<keyof Data & string, string>>> {
  return {
    data: form.data,
    errors: form.errors as Partial<Record<keyof Data & string, string>>,
    setData: form.setData as MinoruFormHook<Data, unknown>['setData'],
    reset: form.reset,
    clearErrors: form.clearErrors,
    setError: form.setError,
    create: (idempotencyKey?: string) =>
      minoruRequest('post', `/minoru/forms/\${slug}/responses`, form.data as Record<string, unknown>, {
        hasFiles: files,
        idempotencyKey,
        setError: form.setError,
        clearErrors: form.clearErrors,
      }),
    update: (id: number) =>
      minoruRequest('patch', `/minoru/forms/\${slug}/responses/\${id}`, form.data as Record<string, unknown>, {
        hasFiles: files,
        setError: form.setError,
        clearErrors: form.clearErrors,
      }),
    destroy: (id: number) =>
      minoruRequest('delete', `/minoru/forms/\${slug}/responses/\${id}`, {}, {
        hasFiles: false,
        clearErrors: form.clearErrors,
      }),
    validate: () =>
      minoruRequest('post', `/minoru/forms/\${slug}/responses`, form.data as Record<string, unknown>, {
        hasFiles: files,
        precognitive: true,
        setError: form.setError,
        clearErrors: form.clearErrors,
      }),
  }
}

{$overloadBlock}

export function useMinoruForm<Slug extends MinoruFormSlug>(slug: Slug, initial: Partial<MinoruFormData[Slug]> = {}): MinoruFormHook<MinoruFormData[Slug], MinoruFormErrors[Slug]> {
{$branchBlock}

  throw new Error(`Unknown Minoru form: \${slug}`)
}

TS;
    }

    protected function settingHook(SettingRegistry $settings): string
    {
        $slugs = array_keys($settings->definitions());
        $union = $slugs === [] ? 'string' : implode(' | ', array_map(fn (string $slug): string => "'{$slug}'", $slugs));
        $prefix = trim((string) config('minoru.settings.route_prefix', 'minoru/settings'), '/');

        return <<<TS
import { useEffect, useState } from 'react'

export type MinoruSetting = {
  slug: string
  name: string
  singularName: string
  pluralName: string
  type: string
  description: string
  value: unknown
}

export function useMinoruSetting(slug: {$union}, initial?: MinoruSetting | null) {
  const [setting, setSetting] = useState<MinoruSetting | null>(initial ?? null)
  const [missing, setMissing] = useState(false)

  useEffect(() => {
    if (initial) {
      return
    }

    let cancelled = false

    fetch(`/{$prefix}/\${slug}`, { headers: { Accept: 'application/json' }, credentials: 'same-origin' })
      .then(async (response) => {
        if (!response.ok) {
          if (!cancelled) {
            setMissing(true)
            setSetting(null)
          }
          return
        }

        const payload = await response.json() as MinoruSetting
        if (!cancelled) {
          setSetting(payload)
          setMissing(false)
        }
      })

    return () => {
      cancelled = true
    }
  }, [slug, initial])

  return { setting, missing }
}

TS;
    }

    protected function index(FormRegistry $registry, bool $articles = false): string
    {
        $lines = ["export * from './runtime'", "export { useMinoruForm } from './hooks/useMinoruForm'", "export { useMinoruSetting } from './hooks/useMinoruSetting'", "export type { MinoruFormData, MinoruFormErrors, MinoruFormSlug } from './hooks/useMinoruForm'", "export type { MinoruSetting } from './hooks/useMinoruSetting'"];

        foreach ($registry->definitions() as $definition) {
            $slug = $definition->slug();
            $lines[] = "export * from './forms/{$slug}'";
        }

        if ($articles) {
            $lines[] = "export * from './articles'";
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
