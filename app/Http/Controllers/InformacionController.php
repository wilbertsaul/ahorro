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
        $rutas = ['/', '/plazo-fijo'];
        foreach (Oferta::publicables()->with('entidad')->get()->pluck('entidad.slug')->unique()->sort() as $slug) {
            $rutas[] = '/entidad/'.$slug;
        }
        foreach (array_keys(self::PAGINAS) as $p) {
            $rutas[] = '/'.$p;
        }
        $xml = '<?xml version="1.0" encoding="UTF-8"?><urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">';
        foreach ($rutas as $r) {
            $xml .= '<url><loc>'.e(url($r)).'</loc></url>';
        }

        return response($xml.'</urlset>', 200, ['Content-Type' => 'application/xml; charset=utf-8']);
    }
}
