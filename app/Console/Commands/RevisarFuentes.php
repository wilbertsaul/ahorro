<?php

namespace App\Console\Commands;

use App\Ahorro\Descargador;
use App\Ahorro\Evidencia;
use App\Models\Entidad;
use App\Models\Oferta;
use App\Models\Revision;

class RevisarFuentes extends Tarea
{
    protected $signature = 'ahorro:revisar {--entidad= : Revisar solo una entidad, por su slug}';

    protected $description = 'Visita las páginas oficiales, confirma las ofertas y avisa de los cambios';

    protected string $tarea = 'revisar';

    private array $leidos = [];

    protected function ejecutar(): array
    {
        $descargador = app(Descargador::class);
        $cuenta = ['confirmadas' => 0, 'sin_confirmar' => 0, 'sin_acceso' => 0, 'cambios' => 0];
        $semana = now()->format('o-W');
        $entidades = Entidad::with(['ofertas' => fn ($q) => $q->where('estado', '!=', 'descartada')])
            ->when($this->option('entidad'), fn ($q, $s) => $q->where('slug', $s))->orderBy('nombre')->get();

        foreach ($entidades as $e) {
            $activas = $e->ofertas->filter(fn (Oferta $o) => $o->setRelation('entidad', $e)->situacion()[0] !== 'vencida');
            $documentos = $e->documentos ?? [];
            $cambiados = [];
            foreach ($activas->pluck('fuente_url')->push($e->pagina_tarifas)->filter()->unique() as $url) {
                $r = $this->leidos[$url] = $descargador->leer($url, $e);
                if (! $r['ok']) {
                    $cuenta['sin_acceso']++;
                    Revision::anotar('sin_acceso', "$url|{$r['motivo']}|$semana", "{$e->nombre}: no se pudo leer la fuente. {$r['motivo']}.", ['entidad_id' => $e->id, 'url' => $url]);

                    continue;
                }
                $huella = hash('sha256', $r['texto']);
                $antes = $documentos[$url]['huella'] ?? null;
                if ($antes !== null && $antes !== $huella) {
                    $cambiados[] = $url;
                    // En una página web cambian avisos y banners todo el tiempo. Solo un PDF distinto se avisa siempre.
                    if ($r['pdf']) {
                        $cuenta['cambios']++;
                        Revision::anotar('cambio', "$url|$huella", "{$e->nombre}: cambió el tarifario. Compáralo con lo publicado.", ['entidad_id' => $e->id, 'url' => $url]);
                    }
                }
                $documentos[$url] = ['huella' => $huella, 'leido_en' => now()->toDateTimeString()];
            }

            foreach ($activas as $o) {
                $this->enlace($o, $e, $descargador, $semana);
                $r = $this->leidos[$o->fuente_url];
                if (! $r['ok']) {
                    $this->line("  sin acceso     {$e->nombre}, {$o->nombre}: {$r['motivo']}");

                    continue;
                }
                $falta = Evidencia::faltantes($o, $r['texto']);
                $pdfCambiado = $r['pdf'] && in_array($o->fuente_url, $cambiados, true);
                if (! $falta && ! $pdfCambiado) {
                    $o->update(['verificada_en' => now()]);
                    $cuenta['confirmadas']++;
                    $this->line("  confirmada     {$e->nombre}, {$o->nombre}");

                    continue;
                }
                $cuenta['sin_confirmar']++;
                $motivo = $falta ? 'no aparece '.implode(', ', $falta) : 'cambió el tarifario';
                $this->line("  sin confirmar  {$e->nombre}, {$o->nombre}: $motivo");
                Revision::anotar('no_confirmada', "{$o->id}|$motivo|$semana", "{$e->nombre}, {$o->nombre}: $motivo en la fuente.", ['entidad_id' => $e->id, 'oferta_id' => $o->id, 'url' => $o->fuente_url]);
            }
            // Un PDF cambiado conserva su huella anterior hasta que alguien atienda el aviso.
            foreach ($cambiados as $url) {
                if ($this->leidos[$url]['pdf']) {
                    $documentos[$url]['huella'] = $e->documentos[$url]['huella'];
                    $documentos[$url]['nueva'] = hash('sha256', $this->leidos[$url]['texto']);
                }
            }
            $e->update(['documentos' => $documentos]);
        }
        $this->info(json_encode($cuenta));

        return $cuenta;
    }

    private function enlace(Oferta $o, Entidad $e, Descargador $d, string $semana): void
    {
        if (! $o->enlace_apertura) {
            return;
        }
        $r = $this->leidos[$o->enlace_apertura] ??= $d->leer($o->enlace_apertura, $e);
        // Solo se oculta el botón si el enlace está roto o sale del dominio oficial. Un bloqueo al robot no afecta a las personas.
        $ok = ! $r['fuera'] && ! in_array($r['codigo'], [404, 410], true);
        if (! $ok) {
            Revision::anotar('enlace', "{$o->enlace_apertura}|{$r['motivo']}|$semana", "{$e->nombre}, {$o->nombre}: se ocultó el botón de apertura. {$r['motivo']}.", ['entidad_id' => $e->id, 'oferta_id' => $o->id, 'url' => $o->enlace_apertura]);
        }
        $o->update(['enlace_ok' => $ok]);
    }
}
