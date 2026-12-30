@php $canonica = url('/contacto'); @endphp
@extends('plantilla')
@section('portada')<div class="ancho portada corta"><h1>{{ $titulo }}</h1></div>@endsection
@section('cuerpo')
<div class="texto">
@if (config('ahorro.correo'))
<p>Escríbenos para avisar de una tasa equivocada, un enlace roto o una oferta que falta.</p>
<p><a href="mailto:{{ config('ahorro.correo') }}">{{ config('ahorro.correo') }}</a></p>
@else
<p>Pronto publicaremos aquí un correo de contacto.</p>
@endif
@if (config('ahorro.responsable'))<p>Responsable del sitio: {{ config('ahorro.responsable') }}</p>@endif
<p>No podemos abrir cuentas ni ayudarte con claves, tarjetas o transferencias. Para eso, comunícate con tu entidad por sus canales oficiales.</p>
</div>
@endsection
