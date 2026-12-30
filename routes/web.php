<?php

use App\Http\Controllers\InformacionController;
use App\Http\Controllers\OfertasController;
use Illuminate\Support\Facades\Route;

// Público: sin sesión ni cookies.
Route::get('/', [OfertasController::class, 'ahorro']);
Route::get('/plazo-fijo', [OfertasController::class, 'plazo']);
Route::get('/entidad/{slug}', [OfertasController::class, 'entidad'])->where('slug', '[a-z0-9-]+');
Route::get('/estado', [InformacionController::class, 'estado'])->middleware('throttle:60,1');
Route::get('/robots.txt', [InformacionController::class, 'robots']);
Route::get('/sitemap.xml', [InformacionController::class, 'mapa']);
foreach (array_keys(InformacionController::GUIAS) as $guia) {
    Route::get('/guias/'.$guia, [InformacionController::class, 'guia'])->defaults('guia', $guia);
}
foreach (array_keys(InformacionController::PAGINAS) as $pagina) {
    Route::get('/'.$pagina, [InformacionController::class, 'ver'])->defaults('pagina', $pagina);
}
