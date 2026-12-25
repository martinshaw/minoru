<?php

namespace Minoru\Laravel\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Minoru\Laravel\Facades\MinoruArticle;
use Minoru\Laravel\Support\ArticleQuery;

class ArticleController extends Controller
{
    public function index(Request $request, ArticleQuery $articles): JsonResponse
    {
        return response()->json([
            'data' => MinoruArticle::search($articles->filtersFrom($request)),
        ]);
    }

    public function show(string $slug): JsonResponse
    {
        return response()->json(MinoruArticle::findOrFail($slug));
    }

    public function meta(string $slug): JsonResponse
    {
        $meta = MinoruArticle::meta($slug);

        abort_if($meta === null, 404);

        return response()->json($meta);
    }

    public function content(string $slug): JsonResponse
    {
        $content = MinoruArticle::content($slug);

        abort_if($content === null, 404);

        return response()->json($content);
    }
}
