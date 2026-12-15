<?php

use App\Http\Controllers\CerrarSesionController;
use App\Http\Controllers\EntradaController;
use App\Http\Controllers\InicioController;
use Illuminate\Support\Facades\Route;

// Rutas de la 001 (contracts/rutas.md). Cada página con sesión se autoriza en el servidor
// con el Gate acceder-como-rol; ocultar la opción del menú no basta (FR-019).
//
// El middleware `can` interpreta sus argumentos como nombres de parámetros de la ruta, no
// como texto. Por eso cada ruta fija el parámetro `rol` con defaults() y el middleware
// recibe `can:acceder-como-rol,rol`.

Route::get('/', [InicioController::class, 'raiz'])->name('raiz');

Route::get('/acceso', EntradaController::class)->middleware('guest')->name('entrada');

Route::middleware('auth')->group(function () {
    Route::get('/administracion', [InicioController::class, 'provisional'])
        ->defaults('rol', 'administradora')
        ->middleware('can:acceder-como-rol,rol')
        ->name('administracion.inicio');

    Route::get('/staff', [InicioController::class, 'provisional'])
        ->defaults('rol', 'staff')
        ->middleware('can:acceder-como-rol,rol')
        ->name('staff.inicio');

    Route::get('/familias', [InicioController::class, 'provisional'])
        ->defaults('rol', 'padre')
        ->middleware('can:acceder-como-rol,rol')
        ->name('familias.inicio');

    Route::post('/cerrar-sesion', CerrarSesionController::class)->name('cerrar-sesion');
});
