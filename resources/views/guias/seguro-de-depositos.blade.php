@php
use App\Ahorro\Formato as F;
$fsd = config('ahorro.fsd');
$titulo = '¿Es seguro ahorrar en una caja o financiera? El Fondo de Seguro de Depósitos';
$descripcion = 'Qué cubre el Fondo de Seguro de Depósitos en el Perú, hasta qué monto y cómo repartir tus ahorros entre bancos y cajas.';
$datos = [['@type' => 'Article', 'headline' => $titulo, 'inLanguage' => 'es-PE', 'mainEntityOfPage' => $canonica, 'publisher' => ['@type' => 'Organization', 'name' => config('ahorro.sitio'), 'url' => url('/')]]];
@endphp
@extends('plantilla')
@section('portada')<div class="ancho portada corta"><h1>¿Es seguro ahorrar en una caja?</h1><p>Bancos, financieras y cajas comparten el mismo seguro de depósitos.</p></div>@endsection
@section('cuerpo')
<div class="texto guia">
<p>El <b>Fondo de Seguro de Depósitos</b> (FSD) te devuelve tus ahorros si la entidad quiebra, hasta un límite. Cubre a los bancos, financieras, cajas municipales y cajas rurales que son miembros. No pagas nada ni tienes que inscribirte.</p>
<h2>Hasta cuánto cubre</h2>
@if (now()->toDateString() <= $fsd['hasta'])
<p>Hasta <b>{{ F::soles($fsd['monto']) }}</b> por persona en cada entidad, del {{ F::fecha(\Illuminate\Support\Carbon::parse($fsd['desde'])) }} al {{ F::fecha(\Illuminate\Support\Carbon::parse($fsd['hasta'])) }}. El monto se actualiza cada trimestre. <a href="{{ $fsd['fuente'] }}" rel="noopener">Ver la norma</a>.</p>
@else
<p>El monto se actualiza cada trimestre. Consulta el vigente en la página del FSD.</p>
@endif
<p>El límite suma todas tus cuentas en la misma entidad, con sus intereses. Si ahorras en dos entidades, cada una tiene su propio límite.</p>
<h2>Si tienes más que el límite</h2>
<p>Reparte tu dinero entre varias entidades, de modo que en ninguna pases del monto cubierto.</p>
<h2>Las cooperativas tienen otro seguro</h2>
<p>Las cooperativas de ahorro y crédito no están en el FSD. Tienen un fondo propio, con límites mucho menores. Por ahora no las incluimos en la comparación.</p>
<h2>Cómo saber si una entidad es formal</h2>
<ul><li>Búscala en la lista de empresas autorizadas de la <a href="https://www.sbs.gob.pe/" rel="noopener">SBS</a>.</li><li>Desconfía si te prometen ganancias muy por encima de las tasas que ves aquí.</li><li>Nunca deposites en la cuenta de una persona para "abrir" un ahorro.</li></ul>
<p><a class="boton" href="/">Comparar cuentas de ahorro</a></p>
</div>
@endsection
