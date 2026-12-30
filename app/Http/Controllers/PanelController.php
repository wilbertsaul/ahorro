<?php

namespace App\Http\Controllers;

use App\Http\Middleware\SoloPanel;
use App\Models\Entidad;
use App\Models\Oferta;
use App\Models\Revision;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class PanelController
{
    public function formulario()
    {
        return view('panel.entrar', ['configurado' => (bool) config('ahorro.panel')]);
    }

    public function entrar(Request $request)
    {
        $clave = $request->validate(['clave' => 'required|string|max:200'])['clave'];
        $hash = (string) base64_decode((string) config('ahorro.panel'), true);
        if ($hash === '' || ! password_get_info($hash)['algo'] || ! Hash::check($clave, $hash)) {
            return back()->withErrors(['clave' => 'La clave no es correcta.']);
        }
        $request->session()->regenerate();
        $request->session()->put('panel', SoloPanel::marca());

        return redirect('/panel');
    }

    public function salir(Request $request)
    {
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/panel/entrar');
    }

    public function inicio()
    {
        $orden = ['lista' => 0, 'sin-confirmar' => 1, 'vigente' => 2, 'programada' => 3, 'revision' => 4, 'vencida' => 5, 'descartada' => 6];
        $ofertas = Oferta::with('entidad')->get()
            ->each(fn ($o) => $o->sit = $o->situacion())
            ->sortBy(fn ($o) => [$orden[$o->sit[0]], $o->producto, $o->entidad->nombre]);

        return view('panel.inicio', [
            'ofertas' => $ofertas,
            'revisiones' => Revision::with('entidad')->whereNull('atendida_en')->latest('id')->limit(300)->get(),
            'ejecuciones' => DB::table('ejecuciones')->whereIn('id', DB::table('ejecuciones')->selectRaw('max(id)')->groupBy('tarea'))->get(),
        ]);
    }

    public function editar(?Oferta $oferta = null)
    {
        return view('panel.oferta', ['oferta' => $oferta ?? new Oferta(['producto' => 'libre', 'duracion_tipo' => 'fecha', 'tramos' => []]), 'entidades' => Entidad::orderBy('nombre')->get()]);
    }

    public function guardar(Request $request, ?Oferta $oferta = null)
    {
        $d = $request->validate([
            'entidad_id' => 'required|exists:entidades,id',
            'nombre' => 'required|string|max:120',
            'producto' => 'required|in:libre,plazo',
            'canal' => 'nullable|string|max:120',
            'tramos' => 'required|array|max:80',
            'tramos.*' => 'array:desde,hasta,tasa,plazo',
            'tramos.*.*' => 'nullable|string|max:20',
            'tope_saldo' => 'nullable|numeric|min:1',
            'monto_minimo' => 'nullable|numeric|min:0',
            'mantenimiento' => 'nullable|numeric|min:0',
            'mantenimiento_gratis_desde' => 'nullable|numeric|min:0',
            'apertura_desde' => 'nullable|date_format:Y-m-d',
            'apertura_hasta' => 'nullable|date_format:Y-m-d'.($request->filled('apertura_desde') ? '|after_or_equal:apertura_desde' : ''),
            'cupo' => 'nullable|string|max:200',
            'duracion_tipo' => 'required|in:fecha,dias,plazo,regular,no_informada',
            'duracion_hasta' => 'nullable|required_if:duracion_tipo,fecha|date_format:Y-m-d',
            'duracion_dias' => 'nullable|required_if:duracion_tipo,dias|integer|min:1|max:3650',
            'tasa_posterior' => 'nullable|numeric|min:0|max:15',
            'condiciones' => 'nullable|string|max:3000',
            'requisitos' => 'nullable|string|max:300',
            'pasos' => 'nullable|string|max:3000',
            'enlace_apertura' => 'nullable|url:https|max:500',
            'texto_enlace' => 'nullable|string|max:60',
            'fuente_url' => 'required|url:https|max:500',
            'nota' => 'nullable|string|max:2000',
        ], [], ['duracion_hasta' => 'fin de la tasa', 'duracion_dias' => 'días de tasa']);

        $entidad = Entidad::findOrFail($d['entidad_id']);
        foreach (['enlace_apertura', 'fuente_url'] as $campo) {
            if (! empty($d[$campo]) && ! $entidad->esOficial($d[$campo])) {
                throw ValidationException::withMessages([$campo => 'El enlace debe pertenecer a un dominio oficial de '.$entidad->nombre.': '.implode(', ', $entidad->dominios).'.']);
            }
        }
        $d['tramos'] = $this->tramos($d['tramos'], $d['producto']);
        foreach (['condiciones', 'pasos'] as $campo) {
            $d[$campo] = array_values(array_filter(array_map('trim', preg_split('/\R/', $d[$campo] ?? ''))));
        }
        if ($d['producto'] === 'plazo') {
            $d['duracion_tipo'] = 'plazo';
        } elseif ($d['duracion_tipo'] === 'plazo') {
            throw ValidationException::withMessages(['duracion_tipo' => '"Todo el plazo contratado" solo corresponde a plazo fijo.']);
        }
        $d['duracion_hasta'] = $d['duracion_tipo'] === 'fecha' ? $d['duracion_hasta'] : null;
        $d['duracion_dias'] = $d['duracion_tipo'] === 'dias' ? $d['duracion_dias'] : null;
        $d['monto_minimo'] ??= 0;
        $d['mantenimiento'] ??= 0;

        $oferta ??= new Oferta(['clave' => $entidad->slug.'-'.bin2hex(random_bytes(4))]);
        $oferta->fill($d);
        if ($request->input('accion') === 'aprobar') {
            $this->comprobar($oferta);
            $oferta->fill(['estado' => 'aprobada', 'enlace_ok' => true])->verificar(persona: true);
        } else {
            $oferta->estado = 'pendiente';
        }
        $oferta->save();

        return redirect('/panel')->with('aviso', $oferta->estado === 'aprobada' ? 'Cambios guardados y publicados.' : 'Cambios guardados. La oferta no se ve en el sitio.');
    }

    public function verificar(Oferta $oferta)
    {
        $oferta->verificar(persona: true)->save();

        return redirect('/panel')->with('aviso', 'Oferta confirmada hasta el '.$oferta->verificacion_vence->format('d/m/Y').'.');
    }

    public function estado(Request $request, Oferta $oferta)
    {
        $estado = $request->validate(['estado' => 'required|in:aprobada,pendiente,descartada'])['estado'];
        if ($estado === 'aprobada') {
            $this->comprobar($oferta);
            $oferta->verificar(persona: true);
        }
        $oferta->estado = $estado;
        $oferta->save();

        return redirect('/panel')->with('aviso', ['aprobada' => 'Oferta aprobada.', 'pendiente' => 'Oferta retirada del sitio.', 'descartada' => 'Oferta rechazada.'][$estado]);
    }

    /** Atiende los avisos marcados o todos los que se estaban viendo. */
    public function atender(Request $request)
    {
        $d = $request->validate([
            'accion' => 'required|in:seleccionados,todos',
            'hasta' => 'required|integer',
            'ids' => 'array|max:1000',
            'ids.*' => 'integer',
        ]);
        // "Todos" llega hasta el último aviso mostrado: uno que entró después no se da por visto.
        $avisos = Revision::with('entidad')->whereNull('atendida_en')->where('id', '<=', $d['hasta'])
            ->when($d['accion'] === 'seleccionados', fn ($q) => $q->whereIn('id', $d['ids'] ?? []))->get();
        if ($avisos->isEmpty()) {
            return redirect('/panel#avisos')->withErrors(['ids' => 'Marca al menos un aviso.']);
        }
        DB::transaction(function () use ($avisos) {
            foreach ($avisos as $r) {
                // Al atender un cambio de tarifario, el documento nuevo pasa a ser la referencia.
                if ($r->tipo === 'cambio' && ($entidad = $r->entidad?->fresh())) {
                    $docs = $entidad->documentos ?? [];
                    if (isset($docs[$r->url]['nueva'])) {
                        $docs[$r->url]['huella'] = $docs[$r->url]['nueva'];
                        unset($docs[$r->url]['nueva']);
                        $entidad->update(['documentos' => $docs]);
                    }
                }
                $r->update(['atendida_en' => now()]);
            }
        });
        $n = $avisos->count();

        return redirect('/panel')->with('aviso', $n === 1 ? '1 aviso atendido.' : "$n avisos atendidos.");
    }

    public function sbs()
    {
        $fecha = DB::table('tasas_sbs')->max('fecha');
        $filas = DB::table('tasas_sbs')->where('fecha', $fecha)->orderBy('condicion')->orderByDesc('valida')->orderByDesc('trea')->get()->groupBy('condicion');

        return view('panel.sbs', compact('fecha', 'filas'));
    }

    /** Lo mínimo para publicar: fecha de inicio y duración de la tasa conocidas. */
    private function comprobar(Oferta $o): void
    {
        $falta = $o->falta();
        if ($falta) {
            throw ValidationException::withMessages(['accion' => 'No se puede aprobar. Falta: '.implode(', ', $falta).'.']);
        }
    }

    /** Una fila por tramo. "Hasta" vacío significa sin límite. Las filas vacías se ignoran. */
    private function tramos(array $filas, string $producto): array
    {
        $r = [];
        foreach (array_values($filas) as $n => $fila) {
            $f = array_map(fn ($v) => str_replace([',', '%', ' ', 'S/'], '', (string) $v), $fila + ['desde' => '', 'hasta' => '', 'tasa' => '', 'plazo' => '']);
            if (implode('', $f) === '') {
                continue;
            }
            $error = match (true) {
                ! is_numeric($f['desde']) || $f['desde'] < 0 => 'falta el monto desde el que aplica',
                $f['hasta'] !== '' && (! is_numeric($f['hasta']) || $f['hasta'] < $f['desde']) => '"Hasta" debe ser mayor que "Desde"',
                ! is_numeric($f['tasa']) || $f['tasa'] < 0 || $f['tasa'] > 15 => 'la tasa debe ir de 0 a 15',
                $producto === 'plazo' && (! ctype_digit($f['plazo']) || $f['plazo'] < 1) => 'faltan los días del plazo fijo',
                $producto === 'libre' && $f['plazo'] !== '' => 'los días solo se usan en plazo fijo',
                default => null,
            };
            if ($error) {
                throw ValidationException::withMessages(['tramos' => 'Tasas, fila '.($n + 1).': '.$error.'.']);
            }
            $r[] = ['desde' => (float) $f['desde'], 'hasta' => $f['hasta'] === '' ? null : (float) $f['hasta'], 'tasa' => (float) $f['tasa']] + ($producto === 'plazo' ? ['plazo' => (int) $f['plazo']] : []);
        }
        if (! $r) {
            throw ValidationException::withMessages(['tramos' => 'Escribe al menos una tasa.']);
        }

        return $r;
    }
}
