<?php

namespace App\Console\Commands;

use App\Models\Oferta;
use App\Models\Revision;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;

class EnviarResumen extends Tarea
{
    protected $signature = 'ahorro:resumen';

    protected $description = 'Envía un correo solo si hay algo que atender';

    protected string $tarea = 'resumen';

    protected function ejecutar(): array
    {
        $bloques = [];
        $fallas = DB::table('ejecuciones')->where('tarea', '!=', 'resumen')->where('correcta', false)->where('iniciada_en', '>=', now()->subDay())->get();
        if ($fallas->count()) {
            $bloques['Tareas que fallaron'] = $fallas->map(fn ($f) => $f->tarea.': '.(json_decode($f->detalle)->error ?? ''))->all();
        }
        $publicadas = Oferta::publicables()->with('entidad')->get();
        if ($publicadas->isEmpty()) {
            $bloques['El sitio no muestra ninguna oferta'] = ['Verifica o registra ofertas en el panel.'];
        }
        $limite = now()->subHours(config('ahorro.horas_verificacion') - 24);
        if (($p = $publicadas->filter(fn ($o) => $o->verificada_en->lt($limite)))->count()) {
            $bloques['Se ocultarán en menos de 24 horas si no las verificas'] = $p->map(fn ($o) => $o->entidad->nombre.', '.$o->nombre)->values()->all();
        }
        $manana = now()->addDay()->toDateString();
        if (($v = $publicadas->filter(fn ($o) => $o->apertura_hasta && $o->apertura_hasta->toDateString() <= $manana))->count()) {
            $bloques['Dejan de abrirse hoy o mañana'] = $v->map(fn ($o) => $o->entidad->nombre.', '.$o->nombre.' ('.$o->apertura_hasta->format('d/m/Y').')')->values()->all();
        }
        $nuevas = Revision::whereNull('atendida_en')->where('created_at', '>=', now()->subDay())->pluck('mensaje')->all();
        if ($nuevas) {
            $bloques['Avisos nuevos'] = $nuevas;
        }
        if (! $bloques || ! config('ahorro.alerta')) {
            $this->info($bloques ? 'Hay avisos, pero falta ALERTA_CORREO.' : 'Nada que atender.');

            return ['enviado' => false, 'bloques' => count($bloques)];
        }
        $texto = '';
        foreach ($bloques as $titulo => $lineas) {
            $texto .= $titulo."\n".implode("\n", array_map(fn ($l) => '- '.$l, $lineas))."\n\n";
        }
        $texto .= 'Panel: '.url('/panel');
        Mail::raw($texto, fn ($m) => $m->to(config('ahorro.alerta'))->subject(config('ahorro.sitio').': '.implode('; ', array_keys($bloques))));

        return ['enviado' => true, 'bloques' => count($bloques)];
    }
}
