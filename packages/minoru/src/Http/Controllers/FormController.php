<?php

namespace Minoru\Laravel\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Routing\Controller;
use Minoru\Laravel\Forms\FormRegistry;

class FormController extends Controller
{
    public function show(string $form, FormRegistry $registry): JsonResponse
    {
        return response()->json($registry->definition($form)->toFrontend());
    }
}
