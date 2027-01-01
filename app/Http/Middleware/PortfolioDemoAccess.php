<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class PortfolioDemoAccess
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! config('app.portfolio_demo')) {
            return $next($request);
        }

        // A separate public demo must never accept credentials, personal details, orders,
        // gateway callbacks, AI requests, or access to the admin/API surfaces.
        if (! in_array($request->method(), ['GET', 'HEAD'], true)
            || ! $request->is('/', 'up', 'sitemap.xml', 'product/*', 'category/*', 'new-category/*', 'search', 'blog', 'blog/*')) {
            abort(403, 'This portfolio demo is read-only. No accounts, orders or payments are accepted.');
        }

        return $next($request);
    }
}
