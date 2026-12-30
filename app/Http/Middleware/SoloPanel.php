<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SoloPanel
{
    /** La sesión queda atada a la clave vigente: al cambiarla, se cierran las sesiones abiertas. */
    public static function marca(): string
    {
        return hash('sha256', 'panel|'.config('ahorro.panel').'|'.config('app.key'));
    }

    public function handle(Request $request, Closure $next): Response
    {
        if (! config('ahorro.panel') || ! hash_equals(self::marca(), (string) $request->session()->get('panel'))) {
            return redirect('/panel/entrar');
        }

        return $next($request);
    }
}
