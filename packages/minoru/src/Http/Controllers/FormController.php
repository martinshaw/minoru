<?php

namespace Minoru\Laravel\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Routing\Controller;
use Minoru\Laravel\Facades\MinoruForm;

class FormController extends Controller
{
    public function show(string $form): JsonResponse
    {
        return response()->json(MinoruForm::findOrFail($form));
    }
}
