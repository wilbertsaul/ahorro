@php use App\Ahorro\Formato as F; @endphp
<div class="apertura">
<div>
@if ($o->requisitos)<h3>Necesitas</h3><p>{{ F::junto($o->requisitos) }}.</p>@endif
<h3>Pasos</h3>
<ol>@foreach ($o->pasos ?? [] as $p)<li>{{ $p }}</li>@endforeach</ol>
</div>
<div>
<h3>Ten en cuenta</h3>
<ul>
@foreach ($o->condiciones ?? [] as $c)<li>{{ F::junto($c) }}.</li>@endforeach
<li>{{ $o->apertura_hasta ? 'Se puede abrir del '.F::corta($o->apertura_desde).' al '.F::corta($o->apertura_hasta).'.' : 'Rige desde el '.F::corta($o->apertura_desde).', sin fecha de fin publicada.' }}@if ($o->cupo) {{ F::junto($o->cupo) }}.@endif</li>
@if ($o->producto === 'plazo')
<li>Si retiras antes del plazo, puedes perder la tasa. Al vencer, suele renovarse con la tarifa de ese día.</li>
@else
<li>@if ($o->duracion_tipo === 'regular')Es su tarifa regular, no una promoción. Puede cambiar con aviso previo.@elseif ($o->tasa_posterior !== null)Cuando termine la promoción, la tasa baja a {{ F::tasa($o->tasa_posterior) }}.@else{{ 'La entidad no informa qué tasa paga al terminar la promoción.' }}@endif</li>
@endif
</ul>
</div>
<div class="ir">
@if ($o->enlace_apertura && $o->enlace_ok)
<a class="boton" href="{{ $o->enlace_apertura }}" target="_blank" rel="noopener">{{ $o->texto_enlace ?: 'Abrir en '.$o->entidad->nombre }}</a>
<p>Vas a <b>{{ parse_url($o->enlace_apertura, PHP_URL_HOST) }}</b>, su sitio oficial. Aquí no te pedimos ningún dato.</p>
@else
<p>El enlace de apertura no está disponible. Comunícate con la entidad por sus canales oficiales.</p>
@endif
<p><a href="{{ $o->fuente_url }}" target="_blank" rel="noopener">Ver la fuente de la tasa</a>, verificada el {{ F::corta($o->verificada_en) }}</p>
</div>
</div>
