<?php

use App\Http\Middleware\Cabeceras;
use App\Http\Middleware\SoloPanel;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Support\Facades\Route;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        using: function () {
            // El sitio público no usa sesión ni cookies. Solo el panel las necesita.
            Route::group([], base_path('routes/web.php'));
            Route::middleware('web')->prefix('panel')->group(base_path('routes/panel.php'));
        },
        commands: __DIR__.'/../routes/console.php',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->append(Cabeceras::class);
        // La clave se comprueba antes de buscar nada en la base de datos.
        $middleware->prependToPriorityList(SubstituteBindings::class, SoloPanel::class);
        // El contenedor solo es accesible desde la red interna del proxy.
        $middleware->trustProxies(at: '*');
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
