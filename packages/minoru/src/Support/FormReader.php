<?php

namespace Minoru\Laravel\Support;

use Minoru\Laravel\Forms\FormDefinition;
use Minoru\Laravel\Forms\FormRegistry;
use Minoru\Laravel\Models\FormResponse;

class FormReader
{
    public function __construct(
        protected FormRegistry $registry,
    ) {}

    /**
     * Frontend form definition, ready to seed a Minoru form page.
     *
     * @return array<string, mixed>|null
     */
    public function find(string $slug): ?array
    {
        $definition = $this->registry->definitions()[$slug] ?? null;

        return $definition?->toFrontend();
    }

    /**
     * @return array<string, mixed>
     */
    public function findOrFail(string $slug): array
    {
        $definition = $this->find($slug);

        if ($definition === null) {
            abort(404, 'Form not found.');
        }

        return $definition;
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function all(): array
    {
        return array_values(array_map(
            fn (FormDefinition $definition) => $definition->toFrontend(),
            $this->registry->definitions(),
        ));
    }

    /**
     * Form definitions whose slug, name, or title contains the query.
     *
     * @return list<array<string, mixed>>
     */
    public function search(string $query): array
    {
        $needle = mb_strtolower(trim($query));

        if ($needle === '') {
            return $this->all();
        }

        return array_values(array_filter(
            $this->all(),
            function (array $definition) use ($needle): bool {
                return str_contains(mb_strtolower((string) ($definition['slug'] ?? '')), $needle)
                    || str_contains(mb_strtolower($definition['name']), $needle)
                    || str_contains(mb_strtolower((string) ($definition['singularName'] ?? '')), $needle)
                    || str_contains(mb_strtolower((string) ($definition['pluralName'] ?? '')), $needle)
                    || str_contains(mb_strtolower($definition['title']), $needle);
            },
        ));
    }

    /**
     * One stored response in the same shape as the form API.
     *
     * @return array<string, mixed>|null
     */
    public function response(string $form, int $id): ?array
    {
        if ($this->find($form) === null) {
            return null;
        }

        $response = FormResponse::query()
            ->where('form_name', $form)
            ->whereKey($id)
            ->first();

        return $response ? $this->payload($response) : null;
    }

    /**
     * Stored responses for one form, newest first.
     *
     * @return list<array<string, mixed>>
     */
    public function responses(string $form, ?int $userId = null, int $limit = 20): array
    {
        if ($this->find($form) === null) {
            return [];
        }

        $query = FormResponse::query()
            ->where('form_name', $form)
            ->orderByDesc('id')
            ->limit(max(1, min($limit, 50)));

        if ($userId !== null) {
            $query->where('user_id', $userId);
        }

        return array_values($query
            ->get()
            ->map(fn (FormResponse $response) => $this->payload($response))
            ->all());
    }

    /**
     * @return array<string, mixed>
     */
    protected function payload(FormResponse $response): array
    {
        return [
            'id' => $response->id,
            'form' => $response->form_name,
            'data' => $response->data,
            'created_at' => optional($response->created_at)?->toIso8601String(),
            'updated_at' => optional($response->updated_at)?->toIso8601String(),
        ];
    }
}
