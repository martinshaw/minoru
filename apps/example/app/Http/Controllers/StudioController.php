<?php

namespace App\Http\Controllers;

use Inertia\Inertia;
use Inertia\Response;

class StudioController extends Controller
{
    public function home(): Response
    {
        return Inertia::render('studio/home');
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
