@php $titulo = 'Esta página no existe'; @endphp
@extends('plantilla')
@section('portada')<div class="ancho portada corta"><h1>Esta página no existe</h1></div>@endsection
@section('cuerpo')<div class="texto"><p>El enlace puede estar mal escrito o la página cambió de lugar.</p><p><a href="/">Ver las cuentas que puedes abrir hoy</a></p></div>@endsection
