<?php

namespace App\Console\Commands;

use App\Models\Entidad;
use App\Models\Oferta;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;

class CargarDatos extends Command
{
    protected $signature = 'ahorro:cargar';

    protected $description = 'Carga las entidades y ofertas iniciales. No modifica las que ya existen.';

    public function handle(): int
    {
        $datos = require database_path('datos/iniciales.php');
        $nuevas = 0;
        foreach ($datos['entidades'] as $slug => $e) {
            Entidad::firstOrCreate(['slug' => $slug], $e);
        }
        $ids = Entidad::pluck('id', 'slug');
        foreach ($datos['ofertas'] as $clave => $o) {
            $o['entidad_id'] = $ids[$o['entidad']];
            unset($o['entidad']);
            if (isset($o['verificada_en'])) {
                $o['verificacion_vence'] = Carbon::parse($o['verificada_en'])->addHours(config('ahorro.horas_verificacion'));
            }
            $nuevas += (int) Oferta::firstOrCreate(['clave' => $clave], $o)->wasRecentlyCreated;
        }
        $this->info("$nuevas ofertas nuevas.");

        return self::SUCCESS;
    }
}
