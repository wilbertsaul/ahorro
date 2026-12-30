@php
use App\Ahorro\{Calculadora, Formato as F};
$titulo = 'Qué es la TREA y en qué se diferencia de la TEA';
$descripcion = 'La TREA es lo que de verdad gana tu ahorro en un año, después de comisiones. Mira cómo se calcula, con ejemplos en soles.';
$datos = [['@type' => 'Article', 'headline' => $titulo, 'inLanguage' => 'es-PE', 'mainEntityOfPage' => $canonica, 'publisher' => ['@type' => 'Organization', 'name' => config('ahorro.sitio'), 'url' => url('/')]]];
@endphp
@extends('plantilla')
@section('portada')<div class="ancho portada corta"><h1>¿Qué es la TREA?</h1><p>Es el número que debes mirar para saber cuánto gana tu plata.</p></div>@endsection
@section('cuerpo')
<div class="texto guia">
<p>La <b>TREA</b> (tasa de rendimiento efectivo anual) dice cuánto gana tu depósito en un año, después de descontar comisiones y gastos. Si una cuenta tiene una TREA de 5 % y dejas {{ F::soles(1000) }} un año, ganas {{ F::soles(50) }}.</p>
<h2>TREA y TEA no son lo mismo</h2>
<p>La <b>TEA</b> es la tasa de interés, sin contar comisiones. Si la cuenta no cobra nada, las dos coinciden. Si cobra mantenimiento, la TREA es menor y puede ser negativa: pagas más de lo que ganas.</p>
<p>Por ejemplo, con {{ F::soles(500) }} al 4 % ganas {{ F::soles(20) }} al año. Si la cuenta cobra {{ F::soles(8) }} al mes de mantenimiento, pagas {{ F::soles(96) }} y pierdes plata.</p>
<h2>Cuánto se gana según la tasa</h2>
<p>Si dejas {{ F::soles(10000) }} sin retirar y la cuenta no cobra comisiones:</p>
<div class="desliza" tabindex="0" role="region" aria-label="Ganancia según la tasa"><table class="cifras">
<thead><tr><th scope="col">TREA</th><th scope="col">3 meses</th><th scope="col">6 meses</th><th scope="col">12 meses</th></tr></thead><tbody>
@foreach ([1, 3, 4, 5, 6] as $t)<tr><th scope="row">{{ F::tasa($t) }}</th>@foreach ([90, 180, 360] as $d)<td>{{ F::soles(round(Calculadora::interes(10000, $t, $d), 2), 2) }}</td>@endforeach</tr>@endforeach
</tbody></table></div>
<h2>Tres trampas al comparar</h2>
<ul>
<li><b>Tasas que duran poco.</b> Muchas son promociones de 3 o 6 meses. Después baja la tasa y ganas menos.</li>
<li><b>Tasas con tope.</b> Una cuenta puede pagar 10 %, pero solo por los primeros {{ F::soles(3000) }}.</li>
<li><b>Tasas "hasta".</b> La más alta suele ser para saldos grandes. Busca la que corresponde a tu monto.</li>
</ul>
<p>Por eso aquí ordenamos por los soles que ganarías con tu monto y tu tiempo, no por la tasa más alta.</p>
<p><a class="boton" href="/">Comparar cuentas con mi monto</a></p>
</div>
@endsection
