<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/** Registra cada ejecución para mostrarla en el panel y en /estado. */
abstract class Tarea extends Command
{
    protected string $tarea;

    public function handle(): int
    {
        $id = DB::table('ejecuciones')->insertGetId(['tarea' => $this->tarea, 'iniciada_en' => now()]);
        try {
            $detalle = $this->ejecutar();
            $ok = true;
        } catch (\Throwable $e) {
            report($e);
            $this->error($e->getMessage());
            $detalle = ['error' => mb_substr($e->getMessage(), 0, 500)];
            $ok = false;
        }
        DB::table('ejecuciones')->where('id', $id)->update(['terminada_en' => now(), 'correcta' => $ok, 'detalle' => json_encode($detalle, JSON_UNESCAPED_UNICODE)]);

        return $ok ? self::SUCCESS : self::FAILURE;
    }

    abstract protected function ejecutar(): array;
}
