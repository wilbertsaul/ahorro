@php $canonica = url('/terminos'); @endphp
@extends('plantilla')
@section('portada')<div class="ancho portada corta"><h1>{{ $titulo }}</h1></div>@endsection
@section('cuerpo')
<div class="texto">
<p>{{ config('ahorro.sitio') }} es un sitio informativo e independiente. No pertenece a la SBS ni a ninguna entidad financiera, no capta dinero y no abre cuentas.</p>
<h2>Uso de la información</h2>
<p>Los datos sirven para orientarte y no son asesoría financiera. Las entidades pueden cambiar o terminar una campaña antes de la fecha anunciada. Lo que vale es lo que indiquen su tarifario y tu contrato: confírmalos antes de abrir una cuenta.</p>
<h2>Enlaces</h2>
<p>Los botones llevan a los sitios oficiales de cada entidad. Lo que hagas allí se rige por sus condiciones.</p>
<h2>Marcas</h2>
<p>Los nombres de las entidades pertenecen a sus titulares. Los usamos solo para identificar sus productos.</p>
<h2>Errores</h2>
<p>Si ves un dato equivocado, <a href="/contacto">avísanos</a> y lo revisaremos.</p>
</div>
@endsection
