<?php

namespace Minoru\Laravel\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Minoru\Laravel\Models\Article;
use Minoru\Laravel\Support\ArticlePresenter;
use Minoru\Laravel\Support\ArticleQuery;

class ArticleController extends Controller
{
    public function __construct(
        protected ArticleQuery $articles,
        protected ArticlePresenter $presenter,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $records = $this->articles->published($this->articles->filtersFrom($request))->get();

        return response()->json([
            'data' => $records->map(fn (Article $article) => $this->presenter->meta($article))->values(),
        ]);
    }

    public function show(string $slug): JsonResponse
    {
        return response()->json($this->presenter->full($this->published($slug)));
    }

    public function meta(string $slug): JsonResponse
    {
        return response()->json($this->presenter->meta($this->published($slug)));
    }

    public function content(string $slug): JsonResponse
    {
        return response()->json($this->presenter->content($this->published($slug)));
    }

    protected function published(string $slug): Article
    {
        return Article::query()
            ->published()
            ->where('slug', $slug)
            ->firstOrFail();
    }
}
