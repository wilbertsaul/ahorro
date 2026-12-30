@php
$titulo = $oferta->exists ? $oferta->entidad->nombre.', '.$oferta->nombre : 'Registrar oferta';
$val = fn ($c) => old($c, $oferta->$c instanceof \Illuminate\Support\Carbon ? $oferta->$c->format('Y-m-d') : $oferta->$c);
$lineas = fn ($c) => old($c, implode("\n", $oferta->$c ?? []));
$filas = is_array(old('tramos')) ? array_values(old('tramos')) : ($oferta->tramos ?? []);
$filas = array_merge($filas, array_fill(0, 3, []));
$sit = $oferta->exists ? $oferta->situacion() : null;
@endphp
@extends('panel.base')
@section('cuerpo')
@if ($sit)
<div class="hecho resumen"><p><span class="sit {{ $sit[0] }}">{{ $sit[1] }}</span></p>
<p><a class="revisar" href="{{ $oferta->fuente_url }}" target="_blank" rel="noopener noreferrer">Abrir la fuente oficial</a> Compara la tasa, los montos y las fechas, corrige lo que haga falta y guarda.</p></div>
@endif
<form method="post" action="/panel/oferta{{ $oferta->exists ? '/'.$oferta->id : '' }}" class="editar">@csrf
<fieldset><legend>Tu comentario</legend>
<label class="todo">Solo se ve en el panel <textarea name="nota" rows="3" placeholder="Llamé el 30/12 y confirmaron la tasa">{{ $val('nota') }}</textarea></label></fieldset>
<fieldset><legend>Producto</legend>
<label>Entidad <select name="entidad_id">@foreach ($entidades as $e)<option value="{{ $e->id }}" @selected($val('entidad_id') == $e->id)>{{ $e->nombre }}</option>@endforeach</select></label>
<label>Nombre <input name="nombre" value="{{ $val('nombre') }}" required></label>
<label>Tipo <select name="producto"><option value="libre" @selected($val('producto') === 'libre')>Ahorro, retiras cuando quieras</option><option value="plazo" @selected($val('producto') === 'plazo')>Plazo fijo</option></select></label>
<label>Canal <input name="canal" value="{{ $val('canal') }}" placeholder="Por internet"></label></fieldset>
<fieldset><legend>Tasa</legend>
<div class="todo desliza"><table class="tramos"><thead><tr><th>Desde S/</th><th>Hasta S/</th><th>Tasa %</th><th>Días, solo plazo fijo</th></tr></thead><tbody>
@foreach ($filas as $i => $t)
<tr>@foreach (['desde' => 'Desde', 'hasta' => 'Hasta', 'tasa' => 'Tasa', 'plazo' => 'Días'] as $c => $n)<td><input name="tramos[{{ $i }}][{{ $c }}]" value="{{ $t[$c] ?? '' }}" inputmode="decimal" aria-label="{{ $n }}, fila {{ $i + 1 }}"></td>@endforeach</tr>
@endforeach
</tbody></table><small>Una fila por cada rango de saldo. Deja "Hasta" vacío si no tiene límite. Para quitar una fila, borra sus datos. Si necesitas más filas, guarda y aparecerán otras tres.</small></div>
<label>Saldo máximo que gana la tasa <input name="tope_saldo" inputmode="decimal" value="{{ $val('tope_saldo') }}"></label>
<label>Monto mínimo <input name="monto_minimo" inputmode="decimal" value="{{ $val('monto_minimo') }}"></label>
<label>Mantenimiento mensual <input name="mantenimiento" inputmode="decimal" value="{{ $val('mantenimiento') }}"></label>
<label>Mantenimiento gratis desde <input name="mantenimiento_gratis_desde" inputmode="decimal" value="{{ $val('mantenimiento_gratis_desde') }}"></label></fieldset>
<fieldset><legend>¿Hasta cuándo se puede abrir?</legend>
<label>Desde <input type="date" name="apertura_desde" value="{{ $val('apertura_desde') }}"></label>
<label>Hasta <input type="date" name="apertura_hasta" value="{{ $val('apertura_hasta') }}"></label>
<label class="todo">Cupo o meta <input name="cupo" value="{{ $val('cupo') }}" placeholder="O antes, si se agota el cupo"></label></fieldset>
<fieldset><legend>¿Hasta cuándo se paga la tasa?</legend>
<label>Forma <select name="duracion_tipo">@foreach (['fecha' => 'Hasta una fecha fija', 'dias' => 'Unos días desde que se abre', 'regular' => 'Tarifa regular, sin fecha de fin', 'plazo' => 'Todo el plazo contratado', 'no_informada' => 'No informada'] as $k => $t)<option value="{{ $k }}" @selected($val('duracion_tipo') === $k)>{{ $t }}</option>@endforeach</select></label>
<label>Fecha fija <input type="date" name="duracion_hasta" value="{{ $val('duracion_hasta') }}"></label>
<label>Días desde que se abre <input name="duracion_dias" inputmode="numeric" value="{{ $val('duracion_dias') }}"></label>
<label>Tasa posterior, si se informa <input name="tasa_posterior" inputmode="decimal" value="{{ $val('tasa_posterior') }}"></label></fieldset>
<fieldset><legend>Cómo abrirla</legend>
<label class="todo">Requisitos <input name="requisitos" value="{{ $val('requisitos') }}"></label>
<label class="todo">Pasos, uno por línea <textarea name="pasos" rows="5">{{ $lineas('pasos') }}</textarea></label>
<label class="todo">Advertencias que verá el público, una por línea <textarea name="condiciones" rows="3">{{ $lineas('condiciones') }}</textarea></label>
<label class="todo">Enlace de apertura <input type="url" name="enlace_apertura" value="{{ $val('enlace_apertura') }}"></label>
<label>Texto del botón <input name="texto_enlace" value="{{ $val('texto_enlace') }}" placeholder="Abrir en la entidad"></label></fieldset>
<fieldset><legend>Respaldo</legend>
<label class="todo">Fuente oficial <input type="url" name="fuente_url" value="{{ $val('fuente_url') }}" required></label>
</fieldset>
<div class="enviar"><button name="accion" value="aprobar">Guardar y publicar</button><button class="llano" name="accion" value="guardar">Guardar sin publicar</button><a href="/panel">Cancelar</a></div>
@if ($oferta->estado === 'aprobada')<p>"Guardar sin publicar" retira esta oferta del sitio hasta que la apruebes.</p>@endif
</form>
@endsection
