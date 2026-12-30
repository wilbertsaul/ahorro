<?php

namespace App\Ahorro;

use App\Models\Oferta;
use Illuminate\Support\Carbon;

/** Comprueba que la fuente oficial siga mostrando las tasas y la fecha de fin de la oferta. */
class Evidencia
{
    private const MESES = ['enero', 'febrero', 'marzo', 'abril', 'mayo', 'junio', 'julio', 'agosto', 'septiembre', 'octubre', 'noviembre', 'diciembre'];

    /** @return string[] Lo que no se encontró. Vacío: la fuente respalda la oferta. */
    public static function faltantes(Oferta $o, string $texto): array
    {
        $falta = [];
        foreach (array_unique(array_column($o->tramos, 'tasa'), SORT_REGULAR) as $tasa) {
            if (! preg_match(self::patronTasa((float) $tasa), $texto)) {
                $falta[] = 'tasa '.number_format($tasa, 2).' %';
            }
        }
        foreach (['apertura_hasta' => 'fin de apertura', 'duracion_hasta' => 'fin de la tasa'] as $campo => $nombre) {
            if ($o->$campo && ! preg_match(self::patronFecha($o->$campo), $texto)) {
                $falta[] = $nombre.' '.$o->$campo->format('d/m/Y');
            }
        }
        foreach ($o->evidencias ?? [] as $e) {
            if (mb_stripos($texto, $e) === false) {
                $falta[] = '"'.$e.'"';
            }
        }

        return $falta;
    }

    public static function patronTasa(float $t): string
    {
        [$e, $d] = explode('.', number_format($t, 2, '.', ''));
        $antes = '(?<![\d.,])';
        if ($d === '00') {
            // "5" suelto puede ser cualquier cosa: sin decimales se exige el signo %.
            return "/{$antes}{$e}(?:[.,]0{1,2}(?!\d)|\s*%)/u";
        }
        $dec = str_ends_with($d, '0') ? $d[0].'0?' : $d;

        return "/{$antes}{$e}[.,]{$dec}(?!\d)/u";
    }

    public static function patronFecha(Carbon $f): string
    {
        $mes = self::MESES[$f->month - 1];
        $mes = $f->month === 9 ? 'sep?tiembre' : $mes;
        $anio = '(?:'.$f->year.'|'.substr((string) $f->year, 2).')(?!\d)';

        return "/(?<!\d)0?{$f->day}(?:\s*[\/.-]\s*0?{$f->month}\s*[\/.-]\s*{$anio}|\s+de\s+{$mes}(?:\s+(?:del?|del año))?,?\s+{$f->year})/iu";
    }
}
