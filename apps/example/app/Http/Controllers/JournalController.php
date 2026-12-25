<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Minoru\Laravel\Facades\MinoruArticle;

class JournalController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('studio/blog', [
            'articles' => MinoruArticle::search(['limit' => 12]),
        ]);
    }

    public function search(Request $request): Response
    {
        $search = trim((string) $request->query('q', ''));
        $tag = trim((string) $request->query('tag', ''));
        $filters = ['limit' => 20];

        if ($search !== '') {
            $filters['search'] = $search;
        }

        if ($tag !== '') {
            $filters['tag'] = $tag;
        }

        return Inertia::render('studio/blog-search', [
            'search' => $search,
            'tag' => $tag,
            'tags' => MinoruArticle::tags(),
            'articles' => $search === '' && $tag === '' ? [] : MinoruArticle::search($filters),
        ]);
    }

    public function show(string $slug): Response
    {
        return Inertia::render('studio/blog-show', [
            'article' => MinoruArticle::findOrFail($slug),
            'related' => MinoruArticle::related($slug),
            'tagged' => MinoruArticle::sameTags($slug),
        ]);
    }
}
