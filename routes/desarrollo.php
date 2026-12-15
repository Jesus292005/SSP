<?php

use App\Http\Controllers\Desarrollo\ComponentesController;
use Illuminate\Support\Facades\Route;

// Solo existe en el entorno local (bootstrap/app.php). Fuera de local da 404 (FR-030).
Route::get('/desarrollo/componentes', [ComponentesController::class, 'mostrar'])->name('desarrollo.componentes');

// Destino de las confirmaciones de ejemplo: solo confirma que el formulario se envió.
Route::match(['post', 'delete'], '/desarrollo/componentes/confirmar', [ComponentesController::class, 'confirmar'])
    ->name('desarrollo.componentes.confirmar');
