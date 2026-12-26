<?php

namespace Minoru\Laravel\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Storage;
use Minoru\Laravel\Forms\FormRegistry;
use Minoru\Laravel\Models\FormResponse;
use Minoru\Laravel\Support\ResponseWriter;
use Symfony\Component\HttpFoundation\StreamedResponse;

class FormFileController extends Controller
{
    public function download(
        string $form,
        FormResponse $response,
        string $field,
        Request $request,
        FormRegistry $registry,
        ResponseWriter $writer,
    ): StreamedResponse {
        $definition = $registry->definition($form);
        abort_unless($response->form_name === $definition->slug(), 404);
        $writer->authorize($definition, $request, $response);

        $value = $response->field($field);
        abort_unless(is_array($value) && isset($value['disk'], $value['path']), 404);
        abort_unless(Storage::disk($value['disk'])->exists($value['path']), 404);

        return Storage::disk($value['disk'])->download(
            $value['path'],
            $value['original_name'] ?? basename($value['path']),
        );
    }
}
