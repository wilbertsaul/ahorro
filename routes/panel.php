<?php

use App\Http\Controllers\PanelController;
use App\Http\Middleware\SoloPanel;
use Illuminate\Support\Facades\Route;

Route::get('/entrar', [PanelController::class, 'formulario'])->name('panel.entrar');
Route::post('/entrar', [PanelController::class, 'entrar'])->middleware('throttle:5,1');

Route::middleware(SoloPanel::class)->group(function () {
    Route::get('/', [PanelController::class, 'inicio'])->name('panel');
    Route::post('/salir', [PanelController::class, 'salir']);
    Route::get('/oferta/{oferta?}', [PanelController::class, 'editar'])->whereNumber('oferta');
    Route::post('/oferta/{oferta?}', [PanelController::class, 'guardar'])->whereNumber('oferta');
    Route::post('/oferta/{oferta}/verificar', [PanelController::class, 'verificar'])->whereNumber('oferta');
    Route::post('/oferta/{oferta}/estado', [PanelController::class, 'estado'])->whereNumber('oferta');
    Route::post('/revision/{revision}/atender', [PanelController::class, 'atender'])->whereNumber('revision');
    Route::get('/sbs', [PanelController::class, 'sbs']);
});
