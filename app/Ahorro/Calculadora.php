<?php

namespace App\Ahorro;

use App\Models\Oferta;
use Illuminate\Support\Carbon;

/** Soles ganados con un monto y un tiempo. Año base de 360 días, sin retiros ni ITF. */
class Calculadora
{
    public static function interes(float $capital, float $tasa, int $dias): float
    {
        return $capital * ((1 + $tasa / 100) ** ($dias / 360) - 1);
    }

    /** @return array|null Null si la oferta no aplica para ese monto o plazo. */
    public static function calcular(Oferta $o, float $monto, int $dias, ?Carbon $abre = null): ?array
    {
        $abre ??= now()->startOfDay();
        $esPlazo = $o->producto === 'plazo';
        $tasa = $o->tasaPara($monto, $esPlazo ? $dias : null);
        if ($tasa === null || $monto < $o->monto_minimo) {
            return null;
        }
        $conTasa = $o->diasDeTasa($abre, $dias);
        if ($conTasa === null) {
            return null;
        }
        $promo = min($dias, $conTasa);
        $resto = $dias - $promo;
        $base = $o->tope_saldo !== null ? min($monto, $o->tope_saldo) : $monto;
        $ganaPromo = self::interes($base, $tasa, $promo);
        // Sin tasa posterior informada no se supone ninguna: se cuenta cero y se avisa.
        $ganaResto = $resto > 0 && $o->tasa_posterior !== null ? self::interes($monto + $ganaPromo, $o->tasa_posterior, $resto) : 0.0;
        $cobraMantenimiento = $o->mantenimiento > 0 && $monto < (float) $o->mantenimiento_gratis_desde;
        $costo = $cobraMantenimiento ? $o->mantenimiento * intdiv($dias, 30) : 0.0;

        return [
            'tasa' => $tasa,
            'dias' => $dias,
            'dias_promo' => $promo,
            'dias_resto' => $resto,
            'tasa_hasta' => $abre->copy()->addDays($conTasa),
            'gana_promo' => round($ganaPromo, 2),
            'gana_resto' => round($ganaResto, 2),
            'costo' => round($costo, 2),
            'gana' => round($ganaPromo + $ganaResto - $costo, 2),
            'resto_desconocido' => $resto > 0 && $o->tasa_posterior === null,
            'sobre_tope' => $o->tope_saldo !== null && $monto > $o->tope_saldo,
        ];
    }
}
