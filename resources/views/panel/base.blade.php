@php $v = fn ($f) => asset($f).'?'.substr(md5_file(public_path($f)), 0, 8); @endphp
<!DOCTYPE html>
<html lang="es-PE"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>{{ $titulo }} | Panel</title><meta name="robots" content="noindex">
<link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">
<link rel="stylesheet" href="{{ $v('css/sitio.css') }}"><link rel="stylesheet" href="{{ $v('css/panel.css') }}"><script src="{{ $v('js/panel.js') }}" defer></script></head>
<body class="panel">
@if (session('panel'))
<header class="ancho"><nav><a href="/panel">Ofertas</a><a href="/panel/oferta">Registrar oferta</a><a href="/panel/sbs">Datos de la SBS</a><a href="/" target="_blank">Ver el sitio</a></nav>
<form method="post" action="/panel/salir">@csrf<button class="llano">Salir</button></form></header>
@endif
<main class="ancho"><h1>{{ $titulo }}</h1>
@if (session('aviso'))<p class="hecho" role="status">{{ session('aviso') }}</p>@endif
@if ($errors->any())<ul class="error" role="alert">@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>@endif
@yield('cuerpo')</main></body></html>
