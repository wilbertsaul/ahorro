@php $v = fn ($f) => asset($f).'?'.substr(md5_file(public_path($f)), 0, 8); @endphp
<!DOCTYPE html>
<html lang="es-PE">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>{{ $titulo }} | {{ config('ahorro.sitio') }}</title>
<meta name="description" content="{{ $descripcion ?? $titulo }}">
@isset($canonica)<link rel="canonical" href="{{ $canonica }}">@endisset

<meta name="robots" content="{{ isset($canonica) ? 'index,follow' : 'noindex' }}">
<meta property="og:title" content="{{ $titulo }}">
<meta property="og:description" content="{{ $descripcion ?? $titulo }}">
<meta property="og:locale" content="es_PE">
<meta name="theme-color" content="#bff0e3">
<link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">
<link rel="preload" href="{{ asset('fuentes/bagel.woff2') }}" as="font" type="font/woff2" crossorigin>
<link rel="preload" href="{{ asset('fuentes/bricolage.woff2') }}" as="font" type="font/woff2" crossorigin>
<link rel="stylesheet" href="{{ $v('css/sitio.css') }}">
<script src="{{ $v('js/sitio.js') }}" defer></script>
</head>
<body>
<a class="saltar" href="#contenido">Ir al contenido</a>
<header class="cabecera">
<div class="ancho barra">
<a class="marca" href="/">{{ config('ahorro.sitio') }}</a>
<nav aria-label="Secciones">
<a href="/" @if (($producto ?? '') === 'libre') aria-current="page" @endif>Ahorro</a>
<a href="/plazo-fijo" @if (($producto ?? '') === 'plazo') aria-current="page" @endif>Plazo fijo</a>
</nav>
</div>
@yield('portada')
</header>
<main id="contenido" class="ancho">
@yield('cuerpo')
</main>
<footer class="pie">
<div class="ancho">
<p>Confirma la tasa y las condiciones con la entidad antes de abrir tu cuenta. Este sitio no es un banco, no recibe dinero y nunca te pedirá tu DNI, claves ni datos bancarios.</p>
<nav aria-label="Información">
@foreach (App\Http\Controllers\InformacionController::PAGINAS as $ruta => $nombre)
<a href="/{{ $ruta }}">{{ $nombre }}</a>
@endforeach
</nav>
</div>
</footer>
</body>
</html>
