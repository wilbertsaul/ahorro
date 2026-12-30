<?php

use Illuminate\Support\Facades\Schedule;

// Los vencimientos no necesitan tarea: cada consulta compara las fechas con el día de hoy en Lima.
Schedule::command('ahorro:revisar')->dailyAt('05:00')->withoutOverlapping(60);
Schedule::command('ahorro:sbs')->dailyAt('05:40')->withoutOverlapping(60);
Schedule::command('ahorro:resumen')->dailyAt('07:00');

// A inicios de mes se renuevan casi todas las campañas.
Schedule::command('ahorro:revisar')->cron('0 11,17 1-5 * *')->withoutOverlapping(60);
