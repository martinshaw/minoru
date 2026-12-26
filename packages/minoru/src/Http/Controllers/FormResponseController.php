<?php

namespace Minoru\Laravel\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Minoru\Laravel\Forms\FormRegistry;
use Minoru\Laravel\Http\Requests\StoreFormResponseRequest;
use Minoru\Laravel\Http\Requests\UpdateFormResponseRequest;
use Minoru\Laravel\Models\FormResponse;
use Minoru\Laravel\Support\Lifecycle;
use Minoru\Laravel\Support\ResponseWriter;

class FormResponseController extends Controller
{
    public function store(string $form, StoreFormResponseRequest $request, FormRegistry $registry, ResponseWriter $writer): JsonResponse
    {
        $definition = $registry->definition($form);
        $writer->authorize($definition, $request);

        $response = $writer->create($definition, $request->all(), $request);

        return response()->json($this->payload($response), 201);
    }

    public function show(string $form, FormResponse $response, Request $request, FormRegistry $registry, ResponseWriter $writer, Lifecycle $lifecycle): JsonResponse
    {
        $definition = $registry->definition($form);
        $this->assertBelongs($definition->slug(), $response);
        $writer->authorize($definition, $request, $response);
        $lifecycle->run($definition, $response, 'retrieved');

        return response()->json($this->payload($response));
    }

    public function update(string $form, FormResponse $response, UpdateFormResponseRequest $request, FormRegistry $registry, ResponseWriter $writer): JsonResponse
    {
        $definition = $registry->definition($form);
        $this->assertBelongs($definition->slug(), $response);
        $writer->authorize($definition, $request, $response, true);

        $updated = $writer->update($definition, $response, $request->all());

        return response()->json($this->payload($updated));
    }

    public function destroy(string $form, FormResponse $response, Request $request, FormRegistry $registry, ResponseWriter $writer): JsonResponse
    {
        $definition = $registry->definition($form);
        $this->assertBelongs($definition->slug(), $response);
        $writer->authorize($definition, $request, $response, true);
        $writer->delete($definition, $response);

        return response()->json(['deleted' => true]);
    }

    protected function assertBelongs(string $formName, FormResponse $response): void
    {
        abort_unless($response->form_name === $formName, 404);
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
