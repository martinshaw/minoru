<?php

namespace Minoru\Laravel\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RedirectToApplicationLogin
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->user()) {
            return redirect()->guest(config('minoru.panel.login_url', '/login'));
        }

        return $next($request);
    }
}
