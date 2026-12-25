<?php

namespace Minoru\Laravel\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Routing\Controller;
use Minoru\Laravel\Settings\SettingManager;
use Minoru\Laravel\Settings\SettingRegistry;

class SettingController extends Controller
{
    public function __construct(
        protected SettingRegistry $registry,
        protected SettingManager $settings,
    ) {}

    public function index(): JsonResponse
    {
        return response()->json([
            'data' => $this->settings->publicSettings(),
        ]);
    }

    public function show(string $slug): JsonResponse
    {
        $definition = $this->registry->definitions()[$slug] ?? null;

        if ($definition === null || $definition->isPrivate()) {
            abort(404);
        }

        return response()->json($definition->toPublicArray());
    }
}
