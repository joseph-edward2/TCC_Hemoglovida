<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class SecurityHeaders
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $response->headers->set('X-Frame-Options', 'DENY');
        $response->headers->set('Referrer-Policy', $this->referrerPolicy($request));
        $response->headers->set('X-Permitted-Cross-Domain-Policies', 'none');
        $response->headers->set('Cross-Origin-Opener-Policy', 'same-origin');
        $response->headers->set('Cross-Origin-Resource-Policy', 'same-origin');
        $response->headers->set('Permissions-Policy', 'camera=(), microphone=(), geolocation=()');
        $response->headers->set('X-Robots-Tag', (string) config('hemoglovida.seguranca.robots', 'noindex, nofollow'));

        if (app()->isProduction() && config('hemoglovida.seguranca.hsts', false) && $request->isSecure()) {
            $maxAge = max(31536000, (int) config('hemoglovida.seguranca.hsts_max_age', 31536000));
            $response->headers->set('Strict-Transport-Security', "max-age={$maxAge}");
        }

        $eJson = $request->expectsJson()
            || str_contains((string) $response->headers->get('Content-Type'), 'application/json');

        if ($request->is('api/*') || $eJson) {
            $response->headers->set('Content-Security-Policy', "default-src 'none'");
        }

        if ($eJson) {
            $response->headers->set('Cache-Control', 'no-store');

            return $response;
        }

        if ($request->is('api/*')) {
            if (! $response->headers->has('Cache-Control')) {
                $response->headers->set('Cache-Control', 'no-store');
            }

            return $response;
        }

        $response->headers->set('Content-Security-Policy', $this->contentSecurityPolicy($request));

        if (Auth::guard('doador')->check() && ! $response->headers->has('Cache-Control')) {
            $response->headers->set('Cache-Control', 'no-store');
        }

        return $response;
    }

    private function referrerPolicy(Request $request): string
    {
        return $request->is('/') || $request->is('usuario/index.html')
            ? 'strict-origin-when-cross-origin'
            : 'no-referrer';
    }

    private function contentSecurityPolicy(Request $request): string
    {
        $chaveCsp = $request->is('/') || $request->is('usuario/index.html')
            ? 'hemoglovida.seguranca.csp_home'
            : 'hemoglovida.seguranca.csp_html';

        return (string) config($chaveCsp);
    }
}
