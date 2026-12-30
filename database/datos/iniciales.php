<?php

// Datos leídos en las páginas oficiales el 28/12/2026. Después de la primera carga se editan en el panel.
$visto = '2026-12-28 12:00:00';
$autorizada = '2026-12-28';

$entidad = fn (string $nombre, string $tipo, ?string $sbs, array $dominios, ?string $tarifas = null) => [
    'nombre' => $nombre, 'tipo' => $tipo, 'nombre_sbs' => $sbs, 'dominios' => $dominios,
    'pagina_tarifas' => $tarifas, 'autorizacion_verificada_en' => $autorizada,
];
$tramo = fn (float $desde, ?float $hasta, float $tasa, ?int $plazo = null) => compact('desde', 'hasta', 'tasa') + ($plazo ? ['plazo' => $plazo] : []);
// Tabla de plazo fijo: [[desde, hasta, [plazo => tasa]]]
$tabla = function (array $filas) use ($tramo) {
    $r = [];
    foreach ($filas as [$desde, $hasta, $tasas]) {
        foreach ($tasas as $plazo => $tasa) {
            $r[] = $tramo($desde, $hasta, $tasa, $plazo);
        }
    }

    return $r;
};
$aprobada = ['estado' => 'aprobada', 'verificada_en' => $visto];
$libre = ['producto' => 'libre'] + $aprobada;
$plazo = ['producto' => 'plazo', 'duracion_tipo' => 'plazo', 'texto_enlace' => 'Ver en su página'] + $aprobada;
$porConfirmar = fn (string $nota) => ['producto' => 'libre', 'estado' => 'pendiente', 'nota' => $nota];

return [
    'entidades' => [
        'bancom' => $entidad('Bancom', 'banco', 'BANCOM', ['bancom.pe']),
        'financiera-confianza' => $entidad('Financiera Confianza', 'financiera', 'FINANCIERA CONFIANZA', ['confianza.pe']),
        'mibanco' => $entidad('Mibanco', 'banco', 'MIBANCO', ['mibanco.com.pe']),
        'caja-huancayo' => $entidad('Caja Huancayo', 'caja_municipal', 'CMAC HUANCAYO', ['cajahuancayo.com.pe'], 'https://www.cajahuancayo.com.pe/PCM_TransInformacion/PCM_frmTraInfPro.aspx?cCodigo=12'),
        'scotiabank' => $entidad('Scotiabank', 'banco', 'SCOTIABANK PERU', ['scotiabank.com.pe']),
        'alfin' => $entidad('Alfin Banco', 'banco', 'ALFIN BANCO', ['alfinbanco.pe']),
        'caja-trujillo' => $entidad('Caja Trujillo', 'caja_municipal', 'CMAC TRUJILLO', ['cajatrujillo.com.pe']),
        'compartamos' => $entidad('Compartamos Banco', 'banco', 'COMPARTAMOS BANCO', ['compartamos.com.pe']),
        'pichincha' => $entidad('Banco Pichincha', 'banco', 'BANCO PICHINCHA', ['pichincha.pe', 'pibank.pe']),
        'ripley' => $entidad('Banco Ripley', 'banco', 'BANCO RIPLEY', ['bancoripley.com.pe']),
        'bbva' => $entidad('BBVA', 'banco', 'BBVA', ['bbva.pe']),
        'santander-consumer' => $entidad('Santander Consumer', 'banco', 'BN. SANTANDER CONS.', ['santanderconsumer.com.pe']),
        'caja-ica' => $entidad('Caja Ica', 'caja_municipal', 'CMAC ICA', ['cajaica.pe']),
        'caja-arequipa' => $entidad('Caja Arequipa', 'caja_municipal', 'CMAC AREQUIPA', ['cajaarequipa.pe'], 'https://www.cajaarequipa.pe/tarifario-campanas/'),
        'caja-piura' => $entidad('Caja Piura', 'caja_municipal', 'CMAC PIURA', ['cajapiura.pe']),
        'prymera' => $entidad('Prymera', 'caja_rural', 'CRAC PRYMERA', ['prymera.pe']),
        'efectiva' => $entidad('Banco Efectiva', 'banco', 'BANCO EFECTIVA', ['efectibank.pe', 'efectiva.com.pe']),
        'falabella' => $entidad('Banco Falabella', 'banco', 'BANCO FALABELLA', ['bancofalabella.pe']),
        'banbif' => $entidad('BanBif', 'banco', 'BANBIF', ['banbif.com.pe']),
    ],

    'ofertas' => [
        // Libre disponibilidad
        'bancom-preferencial' => [
            'entidad' => 'bancom', 'nombre' => 'Cuenta Ahorro Preferencial', 'canal' => 'Por internet',
            'tramos' => [$tramo(0, null, 5.00)],
            'apertura_desde' => '2026-12-01', 'apertura_hasta' => '2026-12-31', 'cupo' => 'O antes, si se agota el cupo de la campaña',
            'duracion_tipo' => 'fecha', 'duracion_hasta' => '2027-04-30',
            'condiciones' => ['En agencia la tasa es menor: 3.50 %', 'El banco publica dos fechas de fin de la tasa: 30/04/2027 y 31/05/2027. Mostramos la más corta'],
            'requisitos' => 'DNI, correo y celular. Sin monto mínimo ni mantenimiento',
            'pasos' => ['Completa tus datos', 'Verifica tu identidad', 'Firma los documentos en línea'],
            'enlace_apertura' => 'https://cuentadigital.bancom.pe/producto/cuenta-ahorro',
            'fuente_url' => 'https://www.bancom.pe/promociones/cuenta-ahorro-soles',
        ] + $libre,
        'confianza-app' => [
            'entidad' => 'financiera-confianza', 'nombre' => 'Ahorro Común', 'canal' => 'Desde la app',
            'tramos' => [$tramo(0, 2000, 0.75), $tramo(2000.01, 3500, 2.50), $tramo(3500.01, 5000, 3.50), $tramo(5000.01, 10000, 4.50), $tramo(10000.01, null, 4.80)],
            'apertura_desde' => '2026-12-01', 'apertura_hasta' => '2026-12-31',
            'duracion_tipo' => 'dias', 'duracion_dias' => 180, 'tasa_posterior' => 0.75,
            'condiciones' => ['La tasa depende de tu saldo promedio: si retiras, puede bajar', 'Solo aplica si abres la cuenta en la app'],
            'requisitos' => 'DNI vigente. Sin monto mínimo',
            'pasos' => ['Descarga la app', 'Regístrate con tus datos', 'Fotografía tu DNI y valida tu rostro', 'Crea tu clave', 'Abre la cuenta de ahorro'],
            'enlace_apertura' => 'https://confianza.pe/confianza/aplicacion-movil', 'texto_enlace' => 'Ver la app',
            'fuente_url' => 'https://confianza.pe/docs/2026/12/T008-031%20Tarifario%20Campana%20-%20Ahorro%20Comun%20en%20Canal%20Digital.pdf',
        ] + $libre,
        'mibanco-full-ahorro' => [
            'entidad' => 'mibanco', 'nombre' => 'Full Ahorro', 'canal' => 'Por internet',
            'tramos' => [$tramo(0, null, 4.50)], 'mantenimiento' => 8, 'mantenimiento_gratis_desde' => 1000,
            'apertura_desde' => '2026-11-01', 'apertura_hasta' => '2027-01-02',
            'duracion_tipo' => 'fecha', 'duracion_hasta' => '2027-02-28',
            'condiciones' => ['Cobra S/ 8 de mantenimiento si tu saldo promedio baja de S/ 1,000'],
            'requisitos' => 'DNI y celular. Si ya eres cliente, tu correo registrado. Sin monto mínimo',
            'pasos' => ['Ingresa tu DNI y celular', 'Completa tus datos', 'Registra tu domicilio y valida tu correo', 'Deposita'],
            'enlace_apertura' => 'https://ahorros.mibanco.com.pe/registro/full-ahorro-soles',
            'fuente_url' => 'https://ahorros.mibanco.com.pe/registro/full-ahorro-soles',
        ] + $libre,
        'huancayo-escala-digital' => [
            'entidad' => 'caja-huancayo', 'nombre' => 'Escala tu Ahorro', 'canal' => 'Por internet',
            'tramos' => [$tramo(0, 49999.99, 2.50), $tramo(50000, 99999.99, 3.10), $tramo(100000, null, 4.50)],
            'apertura_desde' => '2026-10-01', 'apertura_hasta' => '2026-12-31',
            'duracion_tipo' => 'dias', 'duracion_dias' => 90,
            'condiciones' => ['En ventanilla la tasa es menor: de 2.25 % a 4.00 % según el saldo'],
            'requisitos' => 'DNI vigente. Sin monto mínimo por internet',
            'pasos' => ['Entra a su portal de cuenta digital', 'Elige cuenta de ahorro', 'Sigue el registro en pantalla'],
            'enlace_apertura' => 'https://cuentadigital.cajahuancayo.com.pe/',
            'fuente_url' => 'https://www.cajahuancayo.com.pe/PCM_TransInformacion/PCM_frmTraInfPro.aspx?cCodigo=12',
        ] + $libre,
        'caja-ica-flexitotal' => [
            'entidad' => 'caja-ica', 'nombre' => 'Flexitotal, modalidad Libre', 'canal' => 'Por internet o app',
            'tramos' => [$tramo(0, 4999.99, 3.00), $tramo(5000, 19999.99, 4.00), $tramo(20000, null, 4.50)],
            'apertura_desde' => '2026-11-01', 'apertura_hasta' => '2026-12-31',
            'duracion_tipo' => 'dias', 'duracion_dias' => 180,
            'condiciones' => ['En tiendas la tasa es menor: de 2.50 % a 4.00 % según el saldo', 'La tasa depende de tu saldo promedio mensual y dura 6 meses, que contamos como 180 días', 'Puede cobrar mantenimiento si tu saldo promedio no supera S/ 1,500', 'Por internet, solo si naciste en el Perú, tienes únicamente nacionalidad peruana y no tienes domicilio ni obligaciones tributarias en otro país'],
            'requisitos' => 'DNI. Sin monto mínimo por canales digitales',
            'pasos' => ['Entra a su portal de cuenta digital', 'Ingresa tu número de DNI', 'Confirma que cumples los requisitos', 'Completa el registro en pantalla'],
            'enlace_apertura' => 'https://cuentadigital.cajaica.pe/apertura/ahorro-flexitotal',
            'fuente_url' => 'https://cajaica.pe/media/FLEXITOTAL-SOLES-NOV-DIC-2026.pdf',
        ] + $libre,
        'scotiabank-cuenta-digital' => [
            'entidad' => 'scotiabank', 'nombre' => 'Cuenta Digital', 'canal' => 'Por internet',
            'tramos' => [$tramo(0, null, 10.00)], 'tope_saldo' => 3000, 'monto_minimo' => 100,
            'apertura_desde' => '2026-12-01', 'apertura_hasta' => '2026-12-31',
            'duracion_tipo' => 'dias', 'duracion_dias' => 90,
            'condiciones' => ['Solo si no eres cliente del banco', 'Debes autorizar el uso de tus datos para fines adicionales y afiliarte a Plin', 'Debes mantener al menos S/ 100 cada mes'],
            'requisitos' => 'DNI y celular',
            'pasos' => ['Entra al enlace', 'Escanea el código QR con tu celular', 'Completa tus datos', 'Autoriza el uso de tus datos y afíliate a Plin'],
            'enlace_apertura' => 'https://mi.scotiabank.com.pe/openmarket/accounts/dni/digital',
            'fuente_url' => 'https://www.scotiabank.com.pe/Personas/Ahorros/Cuentas-Bancarias/cuenta-digital',
        ] + $libre,

        // Plazo fijo
        'alfin-plazo' => [
            'entidad' => 'alfin', 'nombre' => 'Depósito a plazo', 'canal' => 'App, web o agencia',
            'tramos' => $tabla([[500, null, [90 => 4.20, 180 => 4.60, 360 => 5.85, 540 => 6.00, 720 => 6.00, 1080 => 5.00]]]), 'monto_minimo' => 500,
            'apertura_desde' => '2026-12-16', 'apertura_hasta' => '2026-12-31', 'cupo' => 'O antes, si el banco capta S/ 20 millones',
            'requisitos' => 'DNI y S/ 500 como mínimo', 'pasos' => ['Entra a la app, a la banca por internet o a una agencia', 'Elige el monto y el plazo', 'Deposita'],
            'enlace_apertura' => 'https://alfinbanco.pe/ahorros/depositoaplazofijo', 'fuente_url' => 'https://alfinbanco.pe/ahorros/depositoaplazofijo',
        ] + $plazo,
        'huancayo-horizonte-digital' => [
            'entidad' => 'caja-huancayo', 'nombre' => 'Horizonte Plus', 'canal' => 'Por internet',
            // Tramos comprobados: S/ 15,000 a 299,999 en 360 y 720 días.
            'tramos' => [$tramo(15000, 299999.99, 4.90, 180), $tramo(15000, 299999.99, 5.60, 360), $tramo(300000, null, 5.75, 360), $tramo(15000, 299999.99, 5.85, 540), $tramo(15000, 299999.99, 6.10, 720)], 'monto_minimo' => 500,
            'apertura_desde' => '2026-12-01', 'apertura_hasta' => '2026-12-31',
            'condiciones' => ['En ventanilla la tasa es menor: 5.50 % a 360 días', 'Mostramos los montos desde S/ 15,000. Para montos menores, consulta su tarifario'],
            'requisitos' => 'DNI vigente', 'pasos' => ['Registra la apertura en su web', 'Transfiere o deposita el monto'],
            'enlace_apertura' => 'https://cuentadigital.cajahuancayo.com.pe/#/apertura/cuenta-plf/step1', 'texto_enlace' => null,
            'fuente_url' => 'https://www.cajahuancayo.com.pe/PCM_TransInformacion/PCM_frmTraInfPro.aspx?cCodigo=12',
        ] + $plazo,
        'bancom-plazo' => [
            'entidad' => 'bancom', 'nombre' => 'Depósito a plazo fijo', 'canal' => 'Con un asesor',
            'tramos' => $tabla([[1000, null, [90 => 1.00, 180 => 2.50, 360 => 5.50, 540 => 5.50, 720 => 5.25, 1080 => 4.00]]]), 'monto_minimo' => 1000,
            'apertura_desde' => '2026-12-04', 'apertura_hasta' => '2026-12-31',
            'condiciones' => ['Solo para dinero nuevo que venga de otra entidad'],
            'requisitos' => 'DNI y S/ 1,000 como mínimo', 'pasos' => ['Deja tus datos en su página', 'Un asesor te contacta para completar la apertura'],
            'enlace_apertura' => 'https://www.bancom.pe/promociones/dpf-soles', 'fuente_url' => 'https://www.bancom.pe/promociones/dpf-soles',
        ] + $plazo,
        'trujillo-super-tazon' => [
            'entidad' => 'caja-trujillo', 'nombre' => 'Súper Tazón', 'canal' => 'En ventanilla',
            'tramos' => $tabla([
                [1000, 19999.99, [180 => 3.80, 360 => 4.70, 540 => 4.80]], [20000, 49999.99, [180 => 4.00, 360 => 4.90, 540 => 5.00]],
                [50000, 99999.99, [180 => 4.20, 360 => 5.10, 540 => 5.20]], [100000, 199999.99, [180 => 4.40, 360 => 5.30, 540 => 5.40]],
                [200000, null, [180 => 4.80, 360 => 5.50, 540 => 5.70]],
            ]), 'monto_minimo' => 1000,
            'apertura_desde' => '2026-10-19', 'apertura_hasta' => '2026-12-31',
            'condiciones' => ['No aplica en las agencias Tacna, Montenegro, San Juan de Lurigancho, Canto Grande y Gran Chimú'],
            'requisitos' => 'DNI y S/ 1,000 como mínimo', 'pasos' => ['Acércate a una agencia participante', 'Elige el monto y el plazo', 'Deposita en ventanilla'],
            'enlace_apertura' => 'https://www.cajatrujillo.com.pe/Campanias/super-tazon-dpf/tarifario.pdf', 'texto_enlace' => 'Ver el tarifario',
            'fuente_url' => 'https://www.cajatrujillo.com.pe/Campanias/super-tazon-dpf/tarifario.pdf',
        ] + $plazo,
        'compartamos-plazo' => [
            'entidad' => 'compartamos', 'nombre' => 'Depósito a plazo fijo', 'canal' => 'App o agencia',
            'tramos' => $tabla([
                [500, 19999.99, [180 => 4.60, 360 => 4.65, 540 => 4.65, 720 => 4.65]], [20000, 99999.99, [180 => 4.70, 360 => 4.80]],
                [100000, 249999.99, [180 => 4.70, 360 => 5.00]], [250000, null, [180 => 4.70, 360 => 5.10]],
            ]), 'monto_minimo' => 500,
            'apertura_desde' => '2026-11-01', 'apertura_hasta' => '2026-12-31',
            'condiciones' => ['Solo para depósitos nuevos'],
            'requisitos' => 'DNI y S/ 500 como mínimo. En la app necesitas una cuenta de ahorros del banco', 'pasos' => ['Entra a la app o acércate a una agencia', 'Elige el monto y el plazo', 'Deposita'],
            'enlace_apertura' => 'https://www.compartamos.com.pe/cuentas-ahorro/deposito-plazo-fijo', 'fuente_url' => 'https://www.compartamos.com.pe/cuentas-ahorro/deposito-plazo-fijo',
        ] + $plazo,
        'pichincha-plazo-digital' => [
            'entidad' => 'pichincha', 'nombre' => 'Depósito a plazo fijo', 'canal' => 'App o Zona Digital',
            'tramos' => $tabla([[3000, 4999.99, [90 => 1.75, 180 => 1.25, 360 => 1.00]], [5000, null, [90 => 3.75, 180 => 4.25, 360 => 4.25]]]), 'monto_minimo' => 3000,
            'apertura_desde' => '2026-09-10', 'apertura_hasta' => '2026-12-31', 'cupo' => 'O antes, si el banco capta S/ 5 millones',
            'condiciones' => ['En agencia la tasa es menor: 4.15 % a 360 días'],
            'requisitos' => 'DNI y S/ 3,000 como mínimo', 'pasos' => ['Entra a la app o a la Zona Digital', 'Elige el monto y el plazo', 'Deposita'],
            'enlace_apertura' => 'https://www.pichincha.pe/personas/cuenta/deposito-plazo-fijo', 'fuente_url' => 'https://www.pichincha.pe/personas/cuenta/deposito-plazo-fijo',
        ] + $plazo,
        'ripley-plazo' => [
            'entidad' => 'ripley', 'nombre' => 'Depósito a plazo fijo', 'canal' => null,
            'tramos' => $tabla([[1000, null, [180 => 4.00, 270 => 4.00, 360 => 4.00]]]), 'monto_minimo' => 1000,
            'apertura_desde' => '2026-08-14', 'apertura_hasta' => '2026-12-31', 'cupo' => 'O antes, si se agota el fondo de S/ 600,000',
            'requisitos' => 'S/ 1,000 como mínimo', 'pasos' => ['Revisa en su página cómo se abre'],
            'enlace_apertura' => 'https://www.bancoripley.com.pe/ahorros/deposito-plazo-fijo.html', 'fuente_url' => 'https://www.bancoripley.com.pe/ahorros/deposito-plazo-fijo.html',
        ] + $plazo,
        'bbva-plazo-internet' => [
            'entidad' => 'bbva', 'nombre' => 'Depósito a plazo', 'canal' => 'Banca por Internet',
            'tramos' => [$tramo(10000, 29999.99, 3.80, 360)], 'monto_minimo' => 10000,
            'apertura_desde' => '2026-12-01', 'apertura_hasta' => '2026-12-31',
            'condiciones' => ['Solo para contratos nuevos de S/ 10,000 a S/ 29,999 a un año'],
            'requisitos' => 'Acceso a su Banca por Internet', 'pasos' => ['Entra a la Banca por Internet', 'Elige depósito a plazo', 'Indica el monto y el plazo de un año'],
            'enlace_apertura' => 'https://www.bbva.pe/personas/productos/inversiones/depositos/deposito-plazo.html', 'fuente_url' => 'https://www.bbva.pe/personas/productos/inversiones/depositos/deposito-plazo.html',
        ] + $plazo,

        // Falta un dato: no se publican hasta completarlas en el panel.
        'confianza-plazo' => [
            'entidad' => 'financiera-confianza', 'nombre' => 'Depósito a plazo fijo', 'producto' => 'plazo', 'canal' => 'En oficinas',
            'tramos' => [$tramo(20000, 20000, 4.70, 360)], 'apertura_desde' => '2026-12-01', 'apertura_hasta' => '2026-12-31', 'duracion_tipo' => 'plazo',
            'fuente_url' => 'https://confianza.pe/docs/2026/12/T006-055%20Tarifario%20Campana%20-%20DPF.pdf', 'estado' => 'pendiente',
            'nota' => 'Su web indica 4.70 % y la SBS 5.30 % para S/ 20,000 a 360 días. Falta aclararlo y completar los tramos.',
        ],
        'santander-imparable' => [
            'entidad' => 'santander-consumer', 'nombre' => 'Cuenta Imparable', 'canal' => 'Por internet',
            'tramos' => [$tramo(500, null, 5.10)], 'monto_minimo' => 500,
            'apertura_desde' => '2026-11-02', 'apertura_hasta' => '2027-04-30',
            'duracion_tipo' => 'fecha', 'duracion_hasta' => '2027-04-30',
            'condiciones' => ['Solo si la abres por internet. En agencia la tasa es menor: 4.75 %', 'Mantén al menos S/ 500: por debajo pierdes la tasa y cobra S/ 8 al mes'],
            'requisitos' => 'DNI. S/ 500 como mínimo para ganar la tasa',
            'pasos' => ['Regístrate en su página de apertura', 'Valida tus datos', 'Toma una foto de tu DNI y una selfie', 'Recibe tu número de cuenta por correo', 'Recoge tu tarjeta en una agencia'],
            'enlace_apertura' => 'https://abretucuenta.santanderconsumer.com.pe/es/',
            'fuente_url' => 'https://www.santanderconsumer.com.pe/personas/ahorros/cuenta-imparable-santander',
        ] + $porConfirmar('Lista para aprobar. Su página dice: abiertas por internet del 02/11/2026 al 30/04/2027, y desde el 01/05/2027 rige el tarifario.'),
        'arequipa-caja-digital' => [
            'entidad' => 'caja-arequipa', 'nombre' => 'Caja Digital', 'canal' => 'Por internet o app',
            'tramos' => [$tramo(0, 1499.99, 0.20), $tramo(1500, 19999.99, 2.50), $tramo(20000, 49999.99, 3.50), $tramo(50000, null, 4.50)],
            'apertura_desde' => '2026-11-04', 'apertura_hasta' => '2027-01-04',
            'duracion_tipo' => 'fecha', 'duracion_hasta' => '2027-03-31',
            'condiciones' => ['La tasa depende de tu saldo', 'La caja puede terminar la campaña antes'],
            'requisitos' => 'DNI', 'pasos' => ['Entra a su web o descarga su app', 'Elige la cuenta Caja Digital', 'Sigue el registro en pantalla'],
            'enlace_apertura' => 'https://www.cajaarequipa.pe/personas/ahorros/', 'texto_enlace' => 'Ver en su página',
            'fuente_url' => 'https://www.cajaarequipa.pe/wp-content/uploads/2026/11/Tarifario-Campan%CC%83a-Caja-DIGITAL-3.pdf',
        ] + $porConfirmar('Lista para aprobar. Tarifario TTPA/CA 26-10-18, leído el 30/12/2026.'),
        'arequipa-plazo-digital' => [
            'entidad' => 'caja-arequipa', 'nombre' => 'Depósito a plazo fijo', 'canal' => 'Por internet o app',
            'tramos' => $tabla([
                [200, 99999.99, [90 => 4.40, 180 => 4.65, 360 => 5.00, 720 => 5.10, 1080 => 4.60]],
                [100000, 499999.99, [90 => 4.45, 180 => 4.70, 360 => 5.05, 720 => 5.15, 1080 => 4.65]],
                [500000, null, [90 => 4.50, 180 => 4.75, 360 => 5.10, 720 => 5.25, 1080 => 4.70]],
            ]), 'monto_minimo' => 200,
            'apertura_desde' => '2026-01-29', 'apertura_hasta' => '2027-01-04', 'duracion_tipo' => 'plazo',
            'condiciones' => ['En agencia la tasa es menor: 4.90 % a 360 días', 'No aplica para renovaciones', 'La caja puede terminar la campaña antes'],
            'requisitos' => 'DNI y S/ 200 como mínimo', 'pasos' => ['Entra a su app o a la Banca por Internet', 'Elige depósito a plazo fijo', 'Indica el monto y el plazo'],
            'enlace_apertura' => 'https://www.cajaarequipa.pe/personas/ahorros/plazo-fijo/', 'texto_enlace' => 'Ver en su página',
            'fuente_url' => 'https://www.cajaarequipa.pe/wp-content/uploads/2026/11/Tarifarios-campan%CC%83a-Depositos-de-Plazo-fijo-MONEDA-NACIONAL-3.pdf', 'producto' => 'plazo', 'estado' => 'pendiente',
            'nota' => 'Lista para aprobar. Tarifario TTPA/10/a 26-10-08, leído el 30/12/2026.',
        ],
        'piura-light' => [
            'entidad' => 'caja-piura', 'nombre' => 'Cuenta Light', 'canal' => 'Por internet',
            'tramos' => [$tramo(10000, 10000, 4.00)], 'monto_minimo' => 100, 'tasa_posterior' => 0.35,
            'apertura_desde' => '2026-08-01', 'apertura_hasta' => '2026-12-31', 'duracion_tipo' => 'no_informada',
            'condiciones' => ['Tu saldo promedio del mes y tu saldo de fin de mes deben estar en el mismo rango. Si no, paga 0.35 %'],
            'enlace_apertura' => 'https://cuentaahorro.cajapiura.pe/seleccion-de-cuenta',
            'fuente_url' => 'https://www.cajapiura.pe/campanas-y-sorteos/detalles/gana-mas-con-cuenta-light',
        ] + $porConfirmar('Solo está confirmado 4.00 % para S/ 10,000 y un máximo de 4.50 %. Faltan los tramos vigentes y hasta cuándo dura la tasa.'),
        'prymera-rentable' => [
            'entidad' => 'prymera', 'nombre' => 'Ahorro Rentable', 'canal' => 'En agencia',
            'tramos' => [$tramo(200, 5000, 4.50), $tramo(5000.01, 20000, 5.00), $tramo(20000.01, 50000, 5.50), $tramo(50000.01, null, 6.00)], 'monto_minimo' => 200,
            'duracion_tipo' => 'no_informada', 'requisitos' => 'DNI y S/ 200 como mínimo', 'pasos' => ['Deja tus datos en su página', 'La caja te contacta para completar la apertura'],
            'enlace_apertura' => 'https://prymera.pe/landing/ahorro-rentable-de-prymera', 'fuente_url' => 'https://prymera.pe/producto/ahorro-rentable-de-prymera',
        ] + $porConfirmar('Las tasas salen de una cartilla de abril de 2023. Confírmalas en su tarifario actual, que está en imagen, o por teléfono.'),
        'efectiva-ahorro' => [
            'entidad' => 'efectiva', 'nombre' => 'Cuenta de Ahorros Efectiva', 'canal' => 'Por internet o app', 'tramos' => [$tramo(0, null, 4.50)],
            'apertura_desde' => '2026-01-23', 'duracion_tipo' => 'regular',
            'condiciones' => ['Paga intereses desde el primer sol, con cualquier saldo'],
            'requisitos' => 'DNI. Sin monto mínimo ni mantenimiento',
            'pasos' => ['Entra a su web o descarga su app', 'Elige abrir la cuenta de ahorros', 'Sigue el registro en pantalla'],
            'enlace_apertura' => 'https://www.efectibank.pe/ahorros/cuenta-de-ahorros/',
            'fuente_url' => 'https://www.efectibank.pe/ahorros/cuenta-de-ahorros/',
        ] + $porConfirmar('Lista para aprobar. Es su tarifa regular según la cartilla vigente desde el 23/01/2026; la SBS también registra 4.50 %.'),
        'efectiva-plazo-digital' => [
            'entidad' => 'efectiva', 'nombre' => 'Depósito a plazo digital', 'canal' => 'Por internet o app', 'producto' => 'plazo',
            'tramos' => $tabla([[500, 1000000, [90 => 4.50, 180 => 4.75, 360 => 5.25, 540 => 5.50, 720 => 5.70, 1080 => 6.00]]]), 'monto_minimo' => 500,
            'apertura_desde' => '2026-09-09', 'duracion_tipo' => 'plazo',
            'requisitos' => 'DNI y S/ 500 como mínimo', 'pasos' => ['Entra a su web o app', 'Elige el monto y el plazo', 'Deposita'],
            'enlace_apertura' => 'https://www.efectibank.pe/deposito-a-plazo/', 'fuente_url' => 'https://www.efectibank.pe/deposito-a-plazo/', 'estado' => 'pendiente',
            'nota' => 'Compara la tabla con su página antes de aprobar: la leí de una copia de septiembre. La SBS registra 5.00 % a 180 días y aquí figura 4.75 %.',
        ],
        'falabella-ahorro-clasico' => [
            'entidad' => 'falabella', 'nombre' => 'Cuenta Ahorro Clásico', 'tramos' => [$tramo(0, null, 5.00)], 'apertura_hasta' => '2026-12-31',
            'condiciones' => ['Solo si recibes al menos S/ 2,500 en el mes'],
            'duracion_tipo' => 'no_informada', 'fuente_url' => 'https://www.bancofalabella.pe/promociones/detalle/ahorro',
        ] + $porConfirmar('Exige recibir S/ 2,500 al mes. Falta la fecha de inicio y si seguirá en enero.'),
        'compartamos-wow' => [
            'entidad' => 'compartamos', 'nombre' => 'Cuenta WOW', 'tramos' => [$tramo(0, null, 4.60)], 'apertura_desde' => '2026-11-01', 'apertura_hasta' => '2026-12-31',
            'duracion_tipo' => 'no_informada', 'fuente_url' => 'https://productos.compartamos.com.pe/',
        ] + $porConfirmar('Falta saber hasta cuándo dura la tasa.'),
        'banbif-digital' => [
            'entidad' => 'banbif', 'nombre' => 'Cuenta Ahorro Digital', 'canal' => 'Por internet', 'tramos' => [$tramo(0, null, 4.00)],
            'apertura_desde' => '2026-10-01', 'apertura_hasta' => '2027-01-31', 'duracion_tipo' => 'dias', 'duracion_dias' => 365,
            'condiciones' => ['Paga la misma tasa con cualquier saldo', 'La tasa dura un año desde que abres la cuenta'],
            'requisitos' => 'DNI. Sin monto mínimo ni mantenimiento',
            'pasos' => ['Entra a su página', 'Elige abrir la Cuenta Ahorro Digital', 'Sigue el registro en pantalla'],
            'enlace_apertura' => 'https://www.banbif.com.pe/personas/cuentas/cuenta-ahorro/digital',
            'fuente_url' => 'https://www.banbif.com.pe/personas/cuentas/cuenta-ahorro/digital',
        ] + $porConfirmar('Lista para aprobar. Aperturas del 01/10/2026 al 31/01/2027; la tasa se mantiene un año desde la apertura. Leído el 30/12/2026.'),
        'mibanco-super-tasa' => [
            'entidad' => 'mibanco', 'nombre' => 'Súper Tasa', 'tramos' => [$tramo(0, null, 5.00)], 'tope_saldo' => 50000,
            'duracion_tipo' => 'no_informada', 'fuente_url' => 'https://www.mibanco.com.pe/cuentas/super-tasa',
        ] + $porConfirmar('Faltan las fechas de apertura y la duración de la tasa.'),
        'alfin-ahorro-meta' => [
            'entidad' => 'alfin', 'nombre' => 'Ahorro Meta', 'tramos' => [$tramo(0, null, 5.25)],
            'duracion_tipo' => 'no_informada', 'fuente_url' => 'https://www.alfinbanco.pe/ahorros/ahorrometa',
        ] + $porConfirmar('Faltan las fechas de apertura y la duración de la tasa.'),
        'pibank' => [
            'entidad' => 'pichincha', 'nombre' => 'Cuenta Pibank', 'canal' => 'Por internet', 'tramos' => [$tramo(0, null, 5.00)],
            'duracion_tipo' => 'no_informada', 'fuente_url' => 'https://pibank.pe/',
        ] + $porConfirmar('Falta saber desde cuándo rige la tasa y si tiene fin.'),
    ],
];
