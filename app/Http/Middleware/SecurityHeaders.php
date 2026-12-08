<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SecurityHeaders
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $response->headers->set('X-Frame-Options', 'DENY');
        $response->headers->set('X-XSS-Protection', '1; mode=block');
        $response->headers->set('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
        $response->headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        $response->headers->set('Content-Security-Policy', $this->contentSecurityPolicy());

        return $response;
    }

    /**
     * CSP for the admin panel. External hosts are exactly the ones referenced by
     * resources/views/admin (toastr on cdn.bootcss.com, clipboard.js on
     * cdnjs.cloudflare.com, bootstrap/sweetalert2 on cdn.jsdelivr.net, images on
     * storage.googleapis.com and www.google.com). Admin views still use inline
     * <script>/<style> blocks, hence 'unsafe-inline' until they move to nonces.
     */
    protected function contentSecurityPolicy(): string
    {
        $scriptHosts = 'https://cdnjs.cloudflare.com https://cdn.jsdelivr.net cdn.bootcss.com';

        return implode('; ', [
            "default-src 'self'",
            "script-src 'self' 'unsafe-inline' {$scriptHosts}",
            "style-src 'self' 'unsafe-inline' https://cdnjs.cloudflare.com https://cdn.jsdelivr.net cdn.bootcss.com",
            "img-src 'self' data: blob: https://storage.googleapis.com https://www.google.com",
            "font-src 'self' data: https://cdnjs.cloudflare.com https://cdn.jsdelivr.net",
            "connect-src 'self'",
            "frame-ancestors 'none'",
            "base-uri 'self'",
            "form-action 'self'",
            "object-src 'none'",
        ]);
    }
}
