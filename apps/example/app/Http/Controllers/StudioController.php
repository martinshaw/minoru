<?php

namespace App\Http\Controllers;

use Inertia\Inertia;
use Inertia\Response;
use Minoru\Laravel\Models\Article;
use Minoru\Laravel\Support\ArticlePresenter;
use Minoru\Laravel\Support\ArticleQuery;

class StudioController extends Controller
{
    public function home(ArticleQuery $articles, ArticlePresenter $presenter): Response
    {
        $journal = $articles->published(['limit' => 3])
            ->get()
            ->map(fn (Article $article) => $presenter->meta($article))
            ->values()
            ->all();

        return Inertia::render('studio/home', [
            'articles' => $journal,
        ]);
    }

    public function services(): Response
    {
        return Inertia::render('studio/services');
    }

    public function work(): Response
    {
        return Inertia::render('studio/work');
    }

    public function careers(): Response
    {
        return Inertia::render('studio/careers');
    }

    public function about(): Response
    {
        return Inertia::render('studio/about');
    }

    public function contact(): Response
    {
        return Inertia::render('studio/contact');
    }

    public function client(): Response
    {
        return Inertia::render('studio/client');
    }
}
