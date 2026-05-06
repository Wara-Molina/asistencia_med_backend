<?php

use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {

    $this->comment(
        'Sistema de asistencia hospitalaria activo'
    );

});

// Finalizar sesiones vencidas
Schedule::command(
    'asistencia:finalizar-vencidas'
)->everyMinute();
