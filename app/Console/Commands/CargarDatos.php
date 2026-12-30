<?php

namespace App\Console\Commands;

use App\Models\Entidad;
use App\Models\Oferta;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;

class CargarDatos extends Command
{
    protected $signature = 'ahorro:cargar';

    protected $description = 'Carga las entidades y ofertas iniciales. No modifica las aprobadas ni las que retiraste.';

    public function handle(): int
    {
        $datos = require database_path('datos/iniciales.php');
        $nuevas = $completadas = 0;
        foreach ($datos['entidades'] as $slug => $e) {
            $actual = Entidad::firstOrCreate(['slug' => $slug], $e);
            if ($faltan = array_diff($e['dominios'], $actual->dominios)) {
                $actual->update(['dominios' => array_values(array_merge($actual->dominios, $faltan))]);
            }
        }
        $ids = Entidad::pluck('id', 'slug');
        foreach ($datos['ofertas'] as $clave => $o) {
            $o['entidad_id'] = $ids[$o['entidad']];
            unset($o['entidad']);
            if (isset($o['verificada_en'])) {
                $o['verificacion_vence'] = Carbon::parse($o['verificada_en'])->addHours(config('ahorro.horas_verificacion'));
            }
            $actual = Oferta::firstOrCreate(['clave' => $clave], $o);
            $nuevas += (int) $actual->wasRecentlyCreated;
            // Completa una oferta que esperaba datos. No toca las aprobadas, retiradas ni rechazadas.
            if ($actual->estado === 'pendiente' && $actual->duracion_tipo === 'no_informada' && $o['duracion_tipo'] !== 'no_informada') {
                $actual->update($o);
                $completadas++;
            }
        }
        $this->info("$nuevas ofertas nuevas y $completadas completadas.");

        return self::SUCCESS;
    }
}
