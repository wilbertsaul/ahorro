<?php

namespace App\Http\Controllers;

use App\Ahorro\Calculadora;
use App\Models\Entidad;
use App\Models\Oferta;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

class OfertasController
{
    public function ahorro(Request $request)
    {
        $meses = (int) $request->query('meses');
        $meses = in_array($meses, config('ahorro.meses'), true) ? $meses : 6;

        return $this->lista('libre', $this->monto($request), $meses * 30, ['meses' => $meses]);
    }

    public function plazo(Request $request)
    {
        $plazo = (int) $request->query('plazo');

        return $this->lista('plazo', $this->monto($request), in_array($plazo, config('ahorro.plazos'), true) ? $plazo : 360);
    }

    public function entidad(string $slug)
    {
        $entidad = Entidad::where('slug', $slug)->firstOrFail();
        $ofertas = Oferta::publicables()->where('entidad_id', $entidad->id)->orderBy('producto')->get()->each->setRelation('entidad', $entidad);

        $ultima = Oferta::where('entidad_id', $entidad->id)->where('estado', 'aprobada')->orderByDesc('apertura_hasta')->first();

        return view('entidad', compact('entidad', 'ofertas', 'ultima'));
    }

    private function monto(Request $request): float
    {
        $c = config('ahorro.monto');
        $crudo = $request->query('monto', '');
        $n = is_string($crudo) ? str_replace([',', ' ', 'S/'], '', $crudo) : '';

        return is_numeric($n) && $n >= $c['minimo'] ? (float) min($n, $c['maximo']) : (float) $c['defecto'];
    }

    private function lista(string $producto, float $monto, int $dias, array $extra = [])
    {
        $hoy = now()->startOfDay();
        $todas = Oferta::publicables()->with('entidad')->where('producto', $producto)->where('moneda', 'PEN')->get();
        $filas = self::ordenar($todas, $monto, $dias);

        // Regla de tiempo común a todas las filas, para comparar los periodos a simple vista.
        $escala = max($dias, (int) $filas->max(fn ($f) => $producto === 'libre' ? $f['oferta']->diasDeTasa($hoy, $dias) : $dias), 30);
        $marcas = [];
        for ($d = $hoy->copy()->startOfMonth()->addMonth(); ($n = (int) $hoy->diffInDays($d)) < $escala; $d->addMonth()) {
            $marcas[] = ['pos' => $n / $escala * 100, 'fecha' => $d->copy()];
        }

        return view('lista', $extra + [
            'producto' => $producto, 'monto' => $monto, 'dias' => $dias, 'filas' => $filas, 'escala' => $escala, 'marcas' => $marcas,
            'hoy' => $hoy, 'hayOfertas' => $todas->isNotEmpty(), 'verificado' => $todas->max('verificada_en'),
        ]);
    }

    /** Una fila por entidad, con su mejor oferta, de mayor a menor ganancia en soles. */
    public static function ordenar(Collection $ofertas, float $monto, int $dias): Collection
    {
        return $ofertas
            ->map(fn (Oferta $o) => ($c = Calculadora::calcular($o, $monto, $dias)) ? $c + ['oferta' => $o] : null)
            ->filter()
            ->sortBy([['gana', 'desc'], ['dias_promo', 'desc'], fn ($a, $b) => $a['oferta']->entidad->nombre <=> $b['oferta']->entidad->nombre])
            ->unique(fn ($f) => $f['oferta']->entidad_id)
            ->values();
    }
}
