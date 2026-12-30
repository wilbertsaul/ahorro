@php use App\Ahorro\Formato as F; $titulo = 'Ofertas'; $n = $ofertas->filter(fn ($o) => $o->sit[0] === 'vigente')->count(); @endphp
@extends('panel.base')
@section('cuerpo')
<p>{{ $n }} publicadas, {{ $ofertas->filter(fn ($o) => $o->sit[0] === 'lista')->count() }} listas para aprobar y {{ $ofertas->filter(fn ($o) => $o->sit[0] === 'revision')->count() }} incompletas, que no puedes publicar todavía.
@foreach ($ejecuciones as $x) {{ ['revisar' => 'Revisión de páginas', 'sbs' => 'Consulta a la SBS', 'resumen' => 'Resumen'][$x->tarea] ?? $x->tarea }}: {{ $x->correcta === null ? 'en curso' : ($x->correcta ? 'correcta' : 'falló') }}, {{ \Illuminate\Support\Carbon::parse($x->iniciada_en)->format('d/m H:i') }}.@endforeach</p>
@if ($revisiones->isNotEmpty())<p><a href="#avisos">{{ $revisiones->count() === 1 ? 'Hay 1 aviso' : 'Hay '.$revisiones->count().' avisos' }} por atender</a>, al final de la página.</p>@endif
@foreach (['libre' => 'Cuentas de ahorro', 'plazo' => 'Plazo fijo'] as $prod => $nombre)
<h2>{{ $nombre }}</h2>
<div class="desliza"><table class="ofertas"><thead><tr><th>Oferta</th><th>Tasa</th><th>Se abre</th><th>Situación</th><th>Verificada</th><th>Acciones</th></tr></thead><tbody>
@foreach ($ofertas->where('producto', $prod) as $o)
@php $t = collect($o->tramos)->pluck('tasa'); @endphp
<tr><td><a href="/panel/oferta/{{ $o->id }}">{{ $o->entidad->nombre }}</a><br>{{ $o->nombre }}@if ($o->nota)<small>Comentario: {{ $o->nota }}</small>@endif</td>
<td>{{ $t->min() == $t->max() ? F::tasa($t->max()) : number_format($t->min(), 2).' a '.F::tasa($t->max()) }}</td>
<td>{{ $o->apertura_desde?->format('d/m/Y') ?? 'Sin inicio' }}<br>{{ $o->apertura_hasta?->format('d/m/Y') ?? 'Sin fin' }}</td>
<td><span class="sit {{ $o->sit[0] }}">{{ $o->sit[1] }}</span></td>
<td>{{ $o->verificada_en?->format('d/m H:i') ?? 'Nunca' }}@if ($o->verificacion_vence)<br>Vale hasta {{ $o->verificacion_vence->format('d/m H:i') }}@endif<br><a href="{{ $o->fuente_url }}" target="_blank" rel="noopener noreferrer">Fuente</a></td>
<td class="acciones">
<p><a class="revisar" href="/panel/oferta/{{ $o->id }}">Revisar</a></p>
@if ($o->estado === 'aprobada' && $o->sit[0] !== 'vencida')
<form method="post" action="/panel/oferta/{{ $o->id }}/verificar">@csrf<button>Sigue vigente</button></form>
<form method="post" action="/panel/oferta/{{ $o->id }}/estado">@csrf<button class="llano" name="estado" value="pendiente">Retirar</button></form>
@elseif ($o->estado !== 'aprobada' && $o->sit[0] !== 'vencida')
<form method="post" action="/panel/oferta/{{ $o->id }}/estado">@csrf @if (! $o->falta())<button name="estado" value="aprobada">Aprobar</button>@endif
@if ($o->estado === 'pendiente')<button class="llano" name="estado" value="descartada">Rechazar</button>@endif</form>
@endif
</td></tr>
@endforeach
</tbody></table></div>
@endforeach
@if ($revisiones->isNotEmpty())
<section id="avisos">
<h2>Avisos por atender ({{ $revisiones->count() }})</h2>
<p>Atender un aviso solo lo quita de esta lista. No cambia ni publica ninguna oferta. Si dice que cambió el tarifario, compáralo antes de atenderlo.</p>
<form method="post" action="/panel/avisos/atender" data-avisos>@csrf
<input type="hidden" name="hasta" value="{{ $revisiones->max('id') }}">
<div class="barra-avisos"><label class="casilla" hidden><input type="checkbox" data-todos> Marcar todos</label>
<button name="accion" value="seleccionados">Atender seleccionados</button><button class="llano" name="accion" value="todos">Atender todos</button></div>
<ul class="avisos">
@foreach ($revisiones as $r)
<li><label class="casilla"><input type="checkbox" name="ids[]" value="{{ $r->id }}"> <span>{{ $r->mensaje }}</span></label>
<small>{{ $r->created_at->format('d/m/Y H:i') }}@if ($r->url) <a href="{{ $r->url }}" target="_blank" rel="noopener noreferrer">Abrir la fuente</a>@endif @if ($r->oferta_id) <a href="/panel/oferta/{{ $r->oferta_id }}">Revisar la oferta</a>@endif</small></li>
@endforeach
</ul>
</form>
</section>
@endif
@endsection
