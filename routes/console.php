<?php

use App\Support\AlmacenDeTablas;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('tablas:limpiar', function (AlmacenDeTablas $almacen) {
    $this->info('Tablas borradas: '.$almacen->limpiarAntiguas());
})->purpose('Borra las tablas importadas hace más de una hora');

Schedule::command('tablas:limpiar')->hourly();
