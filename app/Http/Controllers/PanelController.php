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
        $orden = ['revision' => 0, 'sin-confirmar' => 1, 'vigente' => 2, 'programada' => 3, 'vencida' => 4, 'descartada' => 5];
        $ofertas = Oferta::with('entidad')->get()
            ->each(fn ($o) => $o->sit = $o->situacion())
            ->sortBy(fn ($o) => [$orden[$o->sit[0]], $o->producto, $o->entidad->nombre]);

        return view('panel.inicio', [
            'ofertas' => $ofertas,
            'revisiones' => Revision::with('entidad')->whereNull('atendida_en')->latest('id')->limit(100)->get(),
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
            'tramos' => 'required|string|max:5000',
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

        return redirect('/panel')->with('aviso', $oferta->estado === 'aprobada' ? 'Oferta aprobada.' : 'Oferta guardada. Falta aprobarla.');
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

    public function atender(Revision $revision)
    {
        // Al atender un cambio de tarifario, el documento nuevo pasa a ser la referencia.
        if ($revision->tipo === 'cambio' && $revision->entidad) {
            $docs = $revision->entidad->documentos ?? [];
            if (isset($docs[$revision->url]['nueva'])) {
                $docs[$revision->url]['huella'] = $docs[$revision->url]['nueva'];
                unset($docs[$revision->url]['nueva']);
                $revision->entidad->update(['documentos' => $docs]);
            }
        }
        $revision->update(['atendida_en' => now()]);

        return redirect('/panel')->with('aviso', 'Aviso atendido.');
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
        $falta = array_filter([
            ! $o->apertura_desde ? 'la fecha desde la que se puede abrir' : null,
            $o->duracion_tipo === 'no_informada' ? 'cuánto dura la tasa' : null,
            ! $o->tramos ? 'la tasa' : null,
            ! $o->pasos ? 'los pasos para abrirla' : null,
            ! $o->enlace_apertura ? 'el enlace de apertura' : null,
        ]);
        if ($falta) {
            throw ValidationException::withMessages(['accion' => 'No se puede aprobar. Falta: '.implode(', ', $falta).'.']);
        }
    }

    /** Una línea por tramo: desde; hasta; tasa; plazo. "Hasta" vacío significa sin límite. */
    private function tramos(string $texto, string $producto): array
    {
        $r = [];
        foreach (array_filter(array_map('trim', preg_split('/\R/', $texto))) as $n => $linea) {
            $p = array_map(fn ($v) => str_replace([',', '%', ' '], '', $v), explode(';', $linea));
            $plazo = $p[3] ?? '';
            $bien = is_numeric($p[0]) && (($p[1] ?? '') === '' || (is_numeric($p[1]) && $p[1] >= $p[0])) && is_numeric($p[2] ?? '') && $p[2] >= 0 && $p[2] <= 15
                && ($producto === 'plazo' ? ctype_digit($plazo) && $plazo > 0 : $plazo === '');
            if (! $bien) {
                throw ValidationException::withMessages(['tramos' => 'Revisa la línea '.($n + 1).' de las tasas. Formato: desde; hasta; tasa'.($producto === 'plazo' ? '; días' : '').'. La tasa va de 0 a 15.']);
            }
            $r[] = ['desde' => (float) $p[0], 'hasta' => $p[1] === '' ? null : (float) $p[1], 'tasa' => (float) $p[2]] + ($producto === 'plazo' ? ['plazo' => (int) $plazo] : []);
        }

        return $r;
    }
}
