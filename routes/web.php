<?php

use App\Http\Controllers\TablaController;
use Illuminate\Support\Facades\Route;

Route::controller(TablaController::class)->group(function () {
    Route::get('/', 'inicio')->name('inicio');
    Route::post('/importar', 'importar')->middleware('throttle:30,1')->name('importar');
    Route::post('/ejemplo', 'ejemplo')->name('ejemplo');
    Route::get('/datos', 'datos')->name('datos');
    Route::get('/exportar/{formato}', 'exportar')
        ->whereIn('formato', array_keys(TablaController::FORMATOS))
        ->middleware('throttle:30,1')
        ->name('exportar');
    Route::post('/cerrar', 'cerrar')->name('cerrar');
});
