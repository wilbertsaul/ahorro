@php $canonica = url('/metodologia'); @endphp
@extends('plantilla')
@section('portada')<div class="ancho portada corta"><h1>{{ $titulo }}</h1></div>@endsection
@section('cuerpo')
<div class="texto">
<h2>Qué ofertas aparecen</h2>
<p>Solo las que hoy se pueden abrir. Cada una debe tener una fuente oficial de la entidad, fecha de inicio, monto y tasa concretos, y una verificación reciente: de las últimas {{ config('ahorro.horas_verificacion') }} horas si la hizo nuestro robot, o de los últimos {{ config('ahorro.dias_verificacion_persona') }} días si la hizo una persona. Si falta algo, no aparece. Al terminar su fecha de apertura, la oferta se retira sola.</p>
<h2>Las dos fechas de cada cuenta</h2>
<p><b>Hasta cuándo puedes abrirla</b> es el último día de la campaña. <b>Hasta cuándo dura la tasa</b> es el tiempo que te la pagan después de abrir. En un plazo fijo, la tasa se mantiene durante todo el plazo contratado, aunque la campaña termine antes. Si es una tarifa regular, no tiene fecha de fin y calculamos que se mantiene durante el tiempo que elegiste, aunque la entidad puede cambiarla.</p>
<h2>Cómo calculamos lo que ganas</h2>
<p>Usamos la tasa de rendimiento efectivo anual (TREA) con años de 360 días:</p>
<p class="formula">ganancia = monto × ((1 + tasa)<sup>días ÷ 360</sup> − 1)</p>
<ul>
<li>Contamos la tasa promocional solo por los días que dura. Después aplicamos la tasa siguiente, si la entidad la informa. Si no la informa, contamos cero.</li>
<li>Respetamos los tramos de saldo y los topes. Una cuenta que paga 10 % solo hasta S/ 3,000 no gana nada por el resto.</li>
<li>Restamos el mantenimiento cuando tu monto no alcanza para evitarlo.</li>
<li>Contamos cada mes como 30 días. Suponemos que no retiras y no incluimos el ITF.</li>
</ul>
<h2>Cómo ordenamos</h2>
<p>Por los soles que ganarías con tu monto y tu tiempo, de mayor a menor. Ninguna entidad paga por aparecer ni por su posición.</p>
<h2>De dónde salen los datos</h2>
<p>De las páginas y tarifarios de cada entidad, que nuestro robot AhorroPeruBot visita a diario cuando el sitio lo permite. Las demás las revisa una persona, que también aprueba cada oferta nueva. Cuando es posible, contrastamos las tasas con las que las entidades declaran a la <a href="{{ config('ahorro.sbs.inicio') }}" rel="noopener">SBS</a>; si la SBS registra una mayor, retiramos la oferta hasta aclararlo.</p>
<h2>Seguro de depósitos</h2>
<p>El Fondo de Seguro de Depósitos cubre hasta {{ App\Ahorro\Formato::soles(config('ahorro.fsd.monto')) }} por persona en cada entidad, del 1 de diciembre de 2026 al 28 de febrero de 2027. El monto cambia cada trimestre. <a href="{{ config('ahorro.fsd.fuente') }}" rel="noopener">Ver la norma</a>.</p>
</div>
@endsection
