@php
$titulo = '¿Cuenta de ahorro o plazo fijo? Cuál te conviene';
$descripcion = 'En una cuenta de ahorro retiras cuando quieras; en un plazo fijo aseguras la tasa. Compara las dos y elige según cuándo necesitarás tu dinero.';
$datos = [['@type' => 'Article', 'headline' => $titulo, 'inLanguage' => 'es-PE', 'mainEntityOfPage' => $canonica, 'publisher' => ['@type' => 'Organization', 'name' => config('ahorro.sitio'), 'url' => url('/')]]];
@endphp
@extends('plantilla')
@section('portada')<div class="ancho portada corta"><h1>¿Ahorro o plazo fijo?</h1><p>Depende de cuándo vas a necesitar tu plata.</p></div>@endsection
@section('cuerpo')
<div class="texto guia">
<div class="desliza" tabindex="0" role="region" aria-label="Diferencias"><table>
<thead><tr><th scope="col"></th><th scope="col">Cuenta de ahorro</th><th scope="col">Plazo fijo</th></tr></thead><tbody>
<tr><th scope="row">Retirar</th><td>Cuando quieras</td><td>Al terminar el plazo</td></tr>
<tr><th scope="row">La tasa</th><td>Puede cambiar</td><td>Fija todo el plazo</td></tr>
<tr><th scope="row">Agregar dinero</th><td>Sí</td><td>Normalmente no</td></tr>
<tr><th scope="row">Si retiras antes</th><td>No pierdes lo ganado</td><td>Puedes perder gran parte del interés</td></tr>
</tbody></table></div>
<h2>Elige una cuenta de ahorro si</h2>
<ul><li>Es tu fondo para emergencias.</li><li>Vas a ir juntando de a pocos.</li><li>No sabes cuándo usarás el dinero.</li></ul>
<h2>Elige un plazo fijo si</h2>
<ul><li>Ya tienes el monto completo.</li><li>No lo necesitarás hasta una fecha que conoces.</li><li>Quieres asegurar la tasa de hoy.</li></ul>
<h2>También puedes combinar</h2>
<p>Deja en una cuenta de ahorro lo que podrías necesitar y pon el resto a plazo fijo. Si divides el plazo fijo en dos o tres depósitos, puedes cancelar uno sin perder el interés de los demás.</p>
<h2>Cuidado con la renovación automática</h2>
<p>Al vencer, muchos plazos fijos se renuevan solos con la tarifa de ese día, que puede ser menor. Anota la fecha y decide antes.</p>
<p><a class="boton" href="/">Ver cuentas de ahorro</a> <a class="boton" href="/plazo-fijo">Ver plazos fijos</a></p>
</div>
@endsection
