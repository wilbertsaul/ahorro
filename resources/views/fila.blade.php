@php
use App\Ahorro\Formato as F;
$o = $oferta; $e = $o->entidad;
$pct = fn ($d) => round(min(100, max(0.8, $d / $escala * 100)), 2);
$diasAbierta = $o->apertura_hasta ? (int) $hoy->diffInDays($o->apertura_hasta) + 1 : $escala;
@endphp
<li @class(['fila', 'primera' => $primera]) data-entidad="{{ $e->slug }}" data-producto="{{ $o->producto }}">
<div class="quien">
@if ($primera)<p class="puesto">La que más te deja</p>@endif
<h2><a href="/entidad/{{ $e->slug }}">{{ $e->nombre }}</a></h2>
<p>{{ $o->nombre }}{{ $o->canal ? '. '.$o->canal : '' }}</p>
@if ($o->condiciones)<p class="limite">{{ F::junto($o->condiciones[0]) }}.</p>@endif
</div>
<div class="gana">
<strong>{{ F::soles($gana, 2) }}</strong>
<p>ganas en {{ $tiempo }}, con {{ F::tasa($tasa) }}@if ($sobre_tope) solo hasta {{ F::soles($o->tope_saldo) }}@endif</p>
</div>
<div class="tiempo">
<div class="barras" aria-hidden="true">
@if ($dias < $escala)<u style="left:{{ $pct($dias) }}%"></u>@endif
<i class="abre" style="width:{{ $pct($diasAbierta) }}%"></i>
<i class="paga" style="width:{{ $pct($dias_promo === $dias && $libre ? $o->diasDeTasa($hoy, $dias) : $dias_promo) }}%"></i>
</div>
<dl>
<div class="abre"><dt>Ábrela {{ $o->apertura_hasta ? 'hasta el' : 'desde el' }}</dt><dd>{{ F::corta($o->apertura_hasta ?? $o->apertura_desde) }}@if ($o->apertura_hasta) <em @class(['pronto' => $o->porVencer()])>{{ F::quedan($o->apertura_hasta) }}</em>@else <em>sin fecha de fin publicada</em>@endif</dd></div>
<div class="paga">@if ($o->duracion_tipo === 'regular')<dt>Tarifa regular</dt><dd>Sin fecha de fin <em>el banco puede cambiarla con aviso previo</em></dd>@else<dt>La tasa dura hasta el</dt><dd>{{ F::corta($tasa_hasta) }} <em>{{ F::dias($o->diasDeTasa($hoy, $dias)) }} si abres hoy</em></dd>@endif</div>
</dl>
</div>
<details>
<summary>Cómo abrirla</summary>
@include('apertura')
</details>
</li>
