<?php

use App\Http\Controllers\Demo\EntrarComoController;
use Illuminate\Support\Facades\Route;

// Solo se carga si App\Demo\ModoDemo::estaActivo() (DemoServiceProvider). En cualquier otro
// caso estas URLs dan 404 (FR-037). El usuario elegido viaja en el cuerpo, nunca en la URL.
Route::get('/demo/entrar-como', [EntrarComoController::class, 'mostrar'])->name('demo.selector');
Route::post('/demo/entrar-como', [EntrarComoController::class, 'entrar'])->name('demo.entrar');
