<?php

namespace App\Ahorro;

use Illuminate\Support\Carbon;

class Formato
{
    public static function soles(float $n, ?int $decimales = null): string
    {
        return "S/\u{A0}".number_format($n, $decimales ?? (floor($n) == $n ? 0 : 2));
    }

    public static function tasa(float $t): string
    {
        return number_format($t, 2)."\u{A0}%";
    }

    /** Evita que "S/ 100" o "3.50 %" se corten entre dos líneas. */
    public static function junto(string $t): string
    {
        return str_replace(['S/ ', ' %'], ["S/\u{A0}", "\u{A0}%"], $t);
    }

    public static function fecha(Carbon $f): string
    {
        return $f->copy()->locale('es')->isoFormat('D [de] MMMM [de] YYYY');
    }

    public static function corta(Carbon $f): string
    {
        return $f->copy()->locale('es')->isoFormat('D MMM YYYY');
    }

    public static function mes(Carbon $f): string
    {
        return rtrim($f->copy()->locale('es')->isoFormat('MMM'), '.');
    }

    public static function dias(int $n): string
    {
        return $n.($n === 1 ? ' día' : ' días');
    }

    public static function quedan(Carbon $fin): string
    {
        $n = (int) now()->startOfDay()->diffInDays($fin);

        return match ($n) { 0 => 'último día', 1 => 'queda 1 día', default => "quedan $n días" };
    }
}
