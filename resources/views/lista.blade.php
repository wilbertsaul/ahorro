@php
use App\Ahorro\Formato as F;
$libre = $producto === 'libre';
$titulo = $libre ? 'Cuentas de ahorro que puedes abrir hoy en el Perú' : 'Depósitos a plazo fijo que puedes abrir hoy en el Perú';
$descripcion = $libre
    ? 'Compara cuánto ganas, hasta cuándo puedes abrir cada cuenta y hasta cuándo te pagan la tasa.'
    : 'Compara cuánto ganas a plazo fijo y hasta cuándo puedes abrir cada depósito.';
$canonica = url($libre ? '/' : '/plazo-fijo');
$tiempo = $libre ? $meses.' meses' : $dias.' días';
@endphp
@extends('plantilla')

@section('portada')
<div class="ancho portada con-chanchito">
<div>
<h1>{{ $libre ? '¿Dónde crece más mi plata?' : '¿Y si la dejo a plazo fijo?' }}</h1>
<p>{{ $libre
    ? 'Cuentas de ahorro para retirar cuando quieras. La primera es la que más soles te deja.'
    : 'Aseguras la tasa, pero no tocas tu plata hasta que termine el plazo. La primera es la que más soles te deja.' }}</p>
<form class="frase" action="{{ $libre ? '/' : '/plazo-fijo' }}" method="get" data-auto>
<label><span>Tengo</span> <span class="monto">S/ <input name="monto" type="text" inputmode="decimal" autocomplete="off" value="{{ number_format($monto, floor($monto) == $monto ? 0 : 2) }}" aria-label="Monto en soles"></span></label>
<fieldset>
<legend>y lo dejaré</legend>
@foreach (config($libre ? 'ahorro.meses' : 'ahorro.plazos') as $n)
<label class="opcion"><input type="radio" name="{{ $libre ? 'meses' : 'plazo' }}" value="{{ $n }}" @checked($n === ($libre ? $meses : $dias))><span>{{ $n }} {{ $libre ? 'meses' : 'días' }}</span></label>
@endforeach
</fieldset>
<button>Calcular</button>
</form>
</div>
@include('chanchito')
</div>
@endsection

@section('cuerpo')
@if (! $hayOfertas)
<section class="vacio">
<h2>Estamos verificando las tasas de este mes</h2>
<p>Las campañas suelen cambiar con el mes. Mostramos una oferta solo cuando su página oficial confirma que sigue abierta. Vuelve a revisar en unas horas.</p>
</section>
@elseif ($filas->isEmpty())
<section class="vacio">
<h2>Ninguna oferta abierta aplica a {{ F::soles($monto) }} por {{ $tiempo }}</h2>
<p>Prueba con otro monto{{ $libre ? '' : ' u otro plazo. Los plazos más ofrecidos son 180 y 360 días' }}.</p>
</section>
@else
<div class="regla" aria-hidden="true">
<p class="leyenda"><span class="abre">Puedes abrirla</span><span class="paga">Te pagan la tasa</span>@if ($dias < $escala)<span class="fin">Tu tiempo</span>@endif</p>
<div @class(['meses', 'larga' => $escala > 240])><b>Hoy</b>@foreach ($marcas as $m)<i @class(['resta' => $m['pos'] < 7 || $m['pos'] > 96]) style="left:{{ round($m['pos'], 2) }}%">{{ F::mes($m['fecha']) }}</i>@endforeach</div>
</div>
<ol class="lista">
@foreach ($filas as $f)
@include('fila', $f + ['primera' => $loop->first && $filas->count() > 1])
@endforeach
</ol>
<div class="notas">
<p>La ganancia supone que depositas {{ F::soles($monto) }} hoy y no retiras. No incluye el ITF.@if ($libre) Si la entidad no informa qué tasa paga al terminar la promoción, contamos cero desde ese día.@endif</p>
<p>Mostramos una oferta por entidad, solo si hoy se puede abrir y la verificamos en las últimas {{ config('ahorro.horas_verificacion') }} horas. Última verificación: {{ F::fecha(\Illuminate\Support\Carbon::parse($verificado)) }}.</p>
@if (now()->toDateString() <= config('ahorro.fsd.hasta'))
<p>Todas están cubiertas por el Fondo de Seguro de Depósitos, hasta {{ F::soles(config('ahorro.fsd.monto')) }} por persona en cada entidad.</p>
@endif
</div>
@endif
@endsection
