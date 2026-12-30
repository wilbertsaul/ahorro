@php $titulo = 'Entrar al panel'; @endphp
@extends('panel.base')
@section('cuerpo')
@if ($configurado)
<form method="post" class="entrar">@csrf<label>Clave <input type="password" name="clave" autocomplete="current-password" required autofocus></label><button>Entrar</button></form>
@else
<p>El panel está cerrado. Para activarlo, ejecuta <code>php artisan panel:clave</code> y copia el resultado en <code>.env</code>.</p>
@endif
@endsection
