<?php

namespace App\Console\Commands;

use App\Ahorro\Bloqueo;
use App\Ahorro\Retasas;
use App\Models\Oferta;
use App\Models\Revision;
use Illuminate\Support\Facades\DB;

class ConsultarSbs extends Tarea
{
    protected $signature = 'ahorro:sbs';

    protected $description = 'Guarda las tasas declaradas a la SBS y las contrasta con las ofertas';

    protected string $tarea = 'sbs';

    protected function ejecutar(): array
    {
        try {
            ['fecha' => $fecha, 'filas' => $filas, 'errores' => $errores] = app(Retasas::class)->capturar();
        } catch (Bloqueo $e) {
            $this->warn($e->getMessage());
            Revision::anotar('sbs_bloqueo', $e->getMessage().now()->format('Y-m'), $e->getMessage().' Contrasta las tasas a mano.', ['url' => config('ahorro.sbs.inicio')]);

            return ['bloqueada' => true, 'motivo' => $e->getMessage()];
        }
        $anteriorFecha = DB::table('tasas_sbs')->where('fecha', '<', $fecha)->max('fecha');
        $anterior = $anteriorFecha ? DB::table('tasas_sbs')->where('fecha', $anteriorFecha)->get() : collect();
        $hoyEntidades = count(array_unique(array_column($filas, 'entidad')));
        $antesEntidades = $anterior->unique('entidad')->count();
        if ($antesEntidades && $hoyEntidades < $antesEntidades * config('ahorro.sbs.cobertura_minima')) {
            throw new \RuntimeException("La SBS devolvió $hoyEntidades entidades y antes eran $antesEntidades. No se guardó nada.");
        }
        $antes = $anterior->keyBy(fn ($f) => $f->entidad.'|'.$f->condicion);
        $ahora = now();
        $guardar = [];
        foreach ($filas as $f) {
            $previa = $antes[$f['entidad'].'|'.$f['condicion']] ?? null;
            if ($f['valida'] && $previa?->valida && abs($f['trea'] - $previa->trea) > config('ahorro.sbs.salto_maximo')) {
                $f['valida'] = false;
                $f['motivo'] = 'Cambió de '.number_format($previa->trea, 2).' % a '.number_format($f['trea'], 2).' % de un día a otro';
            }
            $guardar[] = $f + ['fecha' => $fecha, 'created_at' => $ahora, 'updated_at' => $ahora];
        }
        DB::transaction(function () use ($guardar) {
            foreach (array_chunk($guardar, 200) as $parte) {
                DB::table('tasas_sbs')->upsert($parte, ['fecha', 'entidad', 'condicion'], ['producto', 'monto', 'plazo', 'trea', 'trea_maxima', 'monto_final', 'valida', 'motivo', 'updated_at']);
            }
        });
        $r = ['fecha' => $fecha, 'filas' => count($guardar), 'en_cuarentena' => count(array_filter($guardar, fn ($f) => ! $f['valida'])), 'avisos' => $this->contrastar($guardar), 'errores' => $errores];
        $this->info(json_encode($r, JSON_UNESCAPED_UNICODE));

        return $r;
    }

    /** Si la SBS registra más que la web, algo no cuadra: la oferta sale del sitio hasta aclararlo. */
    private function contrastar(array $filas): int
    {
        $ofertas = Oferta::publicables()->with('entidad')->where('producto', 'plazo')->where('moneda', 'PEN')->get()->groupBy('entidad.nombre_sbs');
        $avisos = 0;
        foreach ($filas as $f) {
            if (! $f['valida'] || ! $f['plazo'] || $f['producto'] !== 'PLAZO FIJO EN SOLES' || ! isset($ofertas[$f['entidad']])) {
                continue;
            }
            $conTasa = $ofertas[$f['entidad']]->filter(fn (Oferta $o) => $o->tasaPara($f['monto'], $f['plazo']) !== null);
            $mejor = $conTasa->max(fn (Oferta $o) => $o->tasaPara($f['monto'], $f['plazo']));
            if ($mejor === null || $f['trea'] <= $mejor + config('ahorro.sbs.tolerancia')) {
                continue;
            }
            foreach ($conTasa as $o) {
                $rev = Revision::anotar('sbs', "{$o->id}|{$f['condicion']}|{$f['trea']}|$mejor",
                    "{$o->entidad->nombre}, {$o->nombre}: la SBS registra ".number_format($f['trea'], 2).' % y la web '.number_format($mejor, 2).' % para S/ '.number_format($f['monto']).' a '.$f['plazo'].' días.',
                    ['entidad_id' => $o->entidad_id, 'oferta_id' => $o->id, 'url' => $o->fuente_url]);
                // Si ya lo revisaste y volviste a aprobar la oferta, el mismo dato no la retira otra vez.
                if ($rev->wasRecentlyCreated) {
                    $o->update(['estado' => 'pendiente']);
                    $avisos++;
                }
            }
        }

        return $avisos;
    }
}
