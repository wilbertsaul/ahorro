@php
$titulo = $oferta->exists ? $oferta->entidad->nombre.', '.$oferta->nombre : 'Registrar oferta';
$val = fn ($c) => old($c, $oferta->$c instanceof \Illuminate\Support\Carbon ? $oferta->$c->format('Y-m-d') : $oferta->$c);
$lineas = fn ($c) => old($c, implode("\n", $oferta->$c ?? []));
$tramos = old('tramos', implode("\n", array_map(fn ($t) => implode('; ', array_filter([$t['desde'], $t['hasta'] ?? '', $t['tasa'], $t['plazo'] ?? null], fn ($x) => $x !== null)), $oferta->tramos ?? [])));
@endphp
@extends('panel.base')
@section('cuerpo')
@if ($oferta->nota)<p class="hecho">{{ $oferta->nota }}</p>@endif
<form method="post" action="/panel/oferta{{ $oferta->exists ? '/'.$oferta->id : '' }}" class="editar">@csrf
<fieldset><legend>Producto</legend>
<label>Entidad <select name="entidad_id">@foreach ($entidades as $e)<option value="{{ $e->id }}" @selected($val('entidad_id') == $e->id)>{{ $e->nombre }}</option>@endforeach</select></label>
<label>Nombre <input name="nombre" value="{{ $val('nombre') }}" required></label>
<label>Tipo <select name="producto"><option value="libre" @selected($val('producto') === 'libre')>Ahorro, retiras cuando quieras</option><option value="plazo" @selected($val('producto') === 'plazo')>Plazo fijo</option></select></label>
<label>Canal <input name="canal" value="{{ $val('canal') }}" placeholder="Por internet"></label></fieldset>
<fieldset><legend>Tasa</legend>
<label class="todo">Tasas, una por línea <textarea name="tramos" rows="6" required>{{ $tramos }}</textarea><small>desde; hasta; tasa. En plazo fijo agrega los días al final: 1000; 19999.99; 4.70; 360. Deja "hasta" vacío si no hay límite: 1000; ; 5.50; 360</small></label>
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
<label class="todo">Condiciones, una por línea <textarea name="condiciones" rows="3">{{ $lineas('condiciones') }}</textarea></label>
<label class="todo">Enlace de apertura <input type="url" name="enlace_apertura" value="{{ $val('enlace_apertura') }}"></label>
<label>Texto del botón <input name="texto_enlace" value="{{ $val('texto_enlace') }}" placeholder="Abrir en la entidad"></label></fieldset>
<fieldset><legend>Respaldo</legend>
<label class="todo">Fuente oficial <input type="url" name="fuente_url" value="{{ $val('fuente_url') }}" required></label>
<label class="todo">Nota interna <textarea name="nota" rows="2">{{ $val('nota') }}</textarea></label></fieldset>
<div class="enviar"><button name="accion" value="aprobar">Guardar y aprobar</button><button class="llano" name="accion" value="guardar">Guardar sin publicar</button></div>
</form>
@endsection
