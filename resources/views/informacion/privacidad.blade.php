@php $canonica = url('/privacidad'); @endphp
@extends('plantilla')
@section('portada')<div class="ancho portada corta"><h1>{{ $titulo }}</h1></div>@endsection
@section('cuerpo')
<div class="texto">
<p>Puedes usar este sitio sin registrarte. No te pedimos tu nombre, DNI, claves ni datos bancarios.</p>
<h2>Qué guardamos</h2>
<p>El servidor registra tu dirección IP, la página visitada, la fecha y el navegador. Usamos esos registros para mantener el sitio seguro y corregir fallas. El monto que escribes viaja en la dirección de la página y puede quedar en ellos, sin tu nombre.</p>
<h2>Cookies y estadísticas</h2>
@if (config('ahorro.google.analytics'))
<p>Si aceptas, usamos Google Analytics para contar visitas y saber qué cuentas interesan más. Google crea cookies llamadas <code>_ga</code>, que duran hasta dos años, y recibe datos como la página visitada, el tipo de equipo y tu ubicación aproximada, en servidores que pueden estar fuera del Perú. Quitamos el monto que escribes antes de enviar la dirección de la página, y no activamos la publicidad personalizada.</p>
<p>Si no aceptas, no se carga Google Analytics. El sitio funciona igual. Guardamos tu respuesta en tu navegador para no volver a preguntarte.</p>
<p><button type="button" data-cambiar-cookies>Cambiar mi respuesta</button></p>
<p>Este sitio no muestra publicidad por ahora.</p>
@else
<p>Las páginas públicas no usan cookies, estadísticas de terceros ni publicidad.</p>
@endif
<h2>Tus derechos</h2>
<p>La Ley N° 29733 te permite acceder a tus datos personales, corregirlos, cancelarlos u oponerte a su uso. Para ejercer esos derechos, usa la página de <a href="/contacto">contacto</a>.</p>
</div>
@endsection
