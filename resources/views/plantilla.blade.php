@php $v = fn ($f) => asset($f).'?'.substr(md5_file(public_path($f)), 0, 8); @endphp
<!DOCTYPE html>
<html lang="es-PE"@if (config('ahorro.google.analytics')) data-ga="{{ config('ahorro.google.analytics') }}"@endif>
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
<meta property="og:type" content="website">
<meta property="og:site_name" content="{{ config('ahorro.sitio') }}">
@isset($canonica)<meta property="og:url" content="{{ $canonica }}">@endisset

<meta property="og:image" content="{{ asset('compartir.png') }}">
<meta property="og:image:width" content="1200">
<meta property="og:image:height" content="630">
<meta name="twitter:card" content="summary_large_image">
@if (config('ahorro.google.verificacion'))<meta name="google-site-verification" content="{{ config('ahorro.google.verificacion') }}">@endif

<meta name="theme-color" content="#bff0e3">
<link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">
<link rel="preload" href="{{ asset('fuentes/bagel.woff2') }}" as="font" type="font/woff2" crossorigin>
<link rel="preload" href="{{ asset('fuentes/bricolage.woff2') }}" as="font" type="font/woff2" crossorigin>
<link rel="stylesheet" href="{{ $v('css/sitio.css') }}">
<script src="{{ $v('js/sitio.js') }}" defer></script>
@if (config('ahorro.google.analytics'))<script src="{{ $v('js/medicion.js') }}" type="module"></script>@endif
@isset($datos)
<script type="application/ld+json">{!! json_encode(['@context' => 'https://schema.org', '@graph' => $datos], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP) !!}</script>
@endisset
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
<nav aria-label="Guías">
@foreach (App\Http\Controllers\InformacionController::GUIAS as $ruta => $nombre)
<a href="/guias/{{ $ruta }}">{{ $nombre }}</a>
@endforeach
</nav>
<nav aria-label="Información">
@foreach (App\Http\Controllers\InformacionController::PAGINAS as $ruta => $nombre)
<a href="/{{ $ruta }}">{{ $nombre }}</a>
@endforeach
@if (config('ahorro.google.analytics'))<button type="button" class="enlace" data-cambiar-cookies>Cambiar cookies</button>@endif
</nav>
</div>
</footer>
@if (config('ahorro.google.analytics'))
<section id="cookies" class="cookies" aria-label="Cookies" hidden>
<p>¿Nos dejas contar tu visita? Usamos cookies de Google Analytics para saber qué cuentas interesan más. No enviamos el monto que escribes. <a href="/privacidad">Más información</a></p>
<div><button type="button" data-cookies="no">No, gracias</button><button type="button" data-cookies="si">Aceptar</button></div>
</section>
@endif
</body>
</html>
