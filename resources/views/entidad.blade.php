@php
use App\Ahorro\Formato as F;
$titulo = 'Cuentas de '.$entidad->nombre.' que puedes abrir hoy';
$descripcion = 'Tasas vigentes, fechas y pasos para abrir una cuenta en '.$entidad->nombre.'.';
if ($ofertas->isNotEmpty()) $canonica = url('/entidad/'.$entidad->slug);
@endphp
@extends('plantilla')

@section('portada')
<div class="ancho portada corta">
<h1>{{ $entidad->nombre }}</h1>
<p>{{ App\Models\Entidad::TIPOS[$entidad->tipo] }} que declara sus tasas a la SBS, verificado el {{ F::fecha($entidad->autorizacion_verificada_en ?? now()) }}.</p>
</div>
@endsection

@section('cuerpo')
@forelse ($ofertas as $o)
<section class="ficha">
<h2>{{ $o->nombre }}</h2>
<p>{{ $o->producto === 'plazo' ? 'Plazo fijo en soles' : 'Cuenta de ahorro en soles, retiras cuando quieras' }}{{ $o->canal ? '. '.$o->canal : '' }}.</p>
@php $plazos = collect($o->tramos)->pluck('plazo')->filter()->unique()->sort()->values(); $montos = collect($o->tramos)->unique(fn ($t) => $t['desde'].'-'.$t['hasta'])->sortBy('desde'); @endphp
<div class="desliza" tabindex="0" role="region" aria-label="Tasas de {{ $o->nombre }}">
<table>
<thead><tr><th scope="col">Si depositas</th>@forelse ($plazos as $p)<th scope="col">{{ $p }} días</th>@empty<th scope="col">Tasa anual (TREA)</th>@endforelse</tr></thead>
<tbody>
@foreach ($montos as $m)
<tr><th scope="row">{{ $m['hasta'] === null ? ($m['desde'] > 0 ? 'Desde '.F::soles($m['desde']) : ($o->tope_saldo ? 'Hasta '.F::soles($o->tope_saldo) : 'Cualquier monto')) : ($m['desde'] > 0 ? F::soles($m['desde']).' a '.F::soles($m['hasta']) : 'Hasta '.F::soles($m['hasta'])) }}</th>
@forelse ($plazos as $p)
@php $t = collect($o->tramos)->first(fn ($x) => $x['plazo'] === $p && $x['desde'] == $m['desde'] && $x['hasta'] == $m['hasta']); @endphp
<td>{{ $t ? F::tasa($t['tasa']) : 'No informada' }}</td>
@empty<td>{{ F::tasa($m['tasa']) }}</td>@endforelse</tr>
@endforeach
</tbody>
</table>
</div>
@if ($o->producto === 'libre' && $o->duracion_tipo !== 'regular')
<p>Si abres hoy, la tasa dura hasta el <b>{{ F::fecha(now()->startOfDay()->addDays($o->diasDeTasa(now()))) }}</b>.</p>
@endif
@include('apertura')
</section>
@empty
<section class="vacio">
<h2>Ahora no hay ofertas confirmadas de {{ $entidad->nombre }}</h2>
<p>Su campaña terminó o estamos verificando la siguiente. <a href="/">Mira las cuentas que sí puedes abrir hoy</a>.</p>
</section>
@endforelse
@endsection
