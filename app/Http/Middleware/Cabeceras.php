<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class Cabeceras
{
    public function handle(Request $request, Closure $next): Response
    {
        $r = $next($request);
        $panel = $request->is('panel', 'panel/*');
        $google = config('ahorro.google.analytics') && ! $panel;
        $ga = 'https://*.google-analytics.com https://*.analytics.google.com https://*.googletagmanager.com';
        $r->headers->add([
            'Content-Security-Policy' => "default-src 'self'; script-src 'self'".($google ? ' https://*.googletagmanager.com' : '')."; connect-src 'self'".($google ? ' '.$ga : '')."; style-src 'self'; style-src-attr 'unsafe-inline'; img-src 'self' data:".($google ? ' '.$ga : '')."; object-src 'none'; base-uri 'self'; form-action 'self'; frame-ancestors 'none'",
            'X-Content-Type-Options' => 'nosniff',
            'Referrer-Policy' => 'strict-origin-when-cross-origin',
            'Permissions-Policy' => 'camera=(), microphone=(), geolocation=(), payment=()',
        ]);
        // Caché corta: una oferta vencida desaparece a los pocos minutos de la medianoche.
        $r->headers->set('Cache-Control', $r->getStatusCode() === 200 && ! $panel ? 'public, max-age=120' : 'no-store, private');
        if ($panel) {
            $r->headers->set('X-Robots-Tag', 'noindex, nofollow');
        }

        return $r;
    }
}
