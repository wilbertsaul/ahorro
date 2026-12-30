<?php

namespace App\Http\Controllers;

use App\Models\Oferta;
use Illuminate\Support\Facades\DB;

class InformacionController
{
    public const PAGINAS = [
        'metodologia' => 'Cómo comparamos las cuentas',
        'terminos' => 'Aviso legal',
        'privacidad' => 'Privacidad',
        'contacto' => 'Contacto',
    ];

    public const GUIAS = [
        'que-es-la-trea' => 'Qué es la TREA',
        'ahorro-o-plazo-fijo' => 'Ahorro o plazo fijo',
        'seguro-de-depositos' => 'Seguro de depósitos',
    ];

    public function guia(string $guia)
    {
        return view('guias.'.$guia, ['canonica' => url('/guias/'.$guia)]);
    }

    public function ver(string $pagina)
    {
        return view('informacion.'.$pagina, ['titulo' => self::PAGINAS[$pagina]]);
    }

    /** Para un monitor externo: 200 si el sitio tiene ofertas y la revisión corrió hace poco. */
    public function estado()
    {
        $ofertas = Oferta::publicables()->count();
        $ultima = DB::table('ejecuciones')->where('tarea', 'revisar')->where('correcta', true)->max('terminada_en');
        $ok = $ofertas > 0 && $ultima && now()->subHours(30)->lt($ultima);

        return response()->json(['correcto' => $ok, 'ofertas' => $ofertas, 'ultima_revision' => $ultima], $ok ? 200 : 503);
    }

    public function robots()
    {
        return response("User-agent: *\nDisallow: /panel\nDisallow: /estado\n\nSitemap: ".url('/sitemap.xml')."\n", 200, ['Content-Type' => 'text/plain; charset=utf-8']);
    }

    public function mapa()
    {
        $ofertas = Oferta::with('entidad')->where('estado', 'aprobada')->get();
        $hoy = $ofertas->max('updated_at');
        $rutas = ['/' => $hoy, '/plazo-fijo' => $hoy];
        foreach ($ofertas->groupBy('entidad.slug')->sortKeys() as $slug => $grupo) {
            $rutas['/entidad/'.$slug] = $grupo->max('updated_at');
        }
        foreach (array_keys(self::GUIAS) as $g) {
            $rutas['/guias/'.$g] = null;
        }
        foreach (array_keys(self::PAGINAS) as $p) {
            $rutas['/'.$p] = null;
        }
        $xml = '<?xml version="1.0" encoding="UTF-8"?><urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">';
        foreach ($rutas as $r => $fecha) {
            $xml .= '<url><loc>'.e(url($r)).'</loc>'.($fecha ? '<lastmod>'.$fecha->toAtomString().'</lastmod>' : '').'</url>';
        }

        return response($xml.'</urlset>', 200, ['Content-Type' => 'application/xml; charset=utf-8']);
    }
}
