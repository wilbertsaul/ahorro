@php $titulo = 'Datos de la SBS'; @endphp
@extends('panel.base')
@section('cuerpo')
@if (! $fecha)<p>Todavía no hay datos. Se consultan cada día a las 05:40, pero la SBS suele bloquear las consultas automáticas. <a href="{{ config('ahorro.sbs.inicio') }}" target="_blank" rel="noopener noreferrer">Consultar en la SBS</a></p>@else
<p>Al {{ \Illuminate\Support\Carbon::parse($fecha)->format('d/m/Y') }}, en Lima. Sirven para contrastar y no se publican.</p>@endif
@foreach ($filas as $condicion => $grupo)
<details><summary>{{ $condicion }}</summary><table><thead><tr><th>Entidad</th><th>Tasa</th><th>Observación</th></tr></thead><tbody>
@foreach ($grupo as $f)<tr><td>{{ $f->entidad }}</td><td>{{ number_format($f->trea, 2) }} %{{ $f->trea_maxima !== null ? ' a '.number_format($f->trea_maxima, 2).' %' : '' }}</td><td>{{ $f->motivo }}</td></tr>@endforeach
</tbody></table></details>
@endforeach
@endsection
