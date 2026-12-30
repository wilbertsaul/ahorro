<?php

return [
    'sitio' => env('SITIO_NOMBRE', 'Ahorro Perú'),
    'responsable' => env('SITIO_RESPONSABLE'),
    'correo' => env('SITIO_CORREO'),

    // Cuánto vale una verificación. Al vencer, la oferta se oculta hasta que se confirme otra vez.
    'horas_verificacion' => 48,
    'dias_verificacion_persona' => 7,
    'dias_por_vencer' => 7,

    // Cobertura del Fondo de Seguro de Depósitos. Cambia cada trimestre.
    'fsd' => ['monto' => 125100, 'desde' => '2026-12-01', 'hasta' => '2027-02-28', 'fuente' => 'https://busquedas.elperuano.pe/dispositivo/NL/2580851-1'],

    // Tiempos que puede elegir la persona. Los meses se cuentan como 30 días, igual que en los tarifarios.
    'meses' => [3, 6, 12],
    'plazos' => [90, 180, 360, 540, 720],
    'monto' => ['defecto' => 10000, 'minimo' => 1, 'maximo' => 10000000],

    'robot' => [
        'agente' => 'AhorroPeruBot/1.0 (+'.rtrim((string) env('APP_URL', 'https://ahorro.jemigra.com'), '/').'/metodologia)',
        'espera' => 20,
        'pausa_ms' => (int) env('ROBOT_PAUSA_MS', 3000),
        'maximo_bytes' => 15 * 1024 * 1024,
    ],

    'sbs' => [
        'inicio' => 'https://www.sbs.gob.pe/app/retasas/paginas/retasasInicio.aspx?p=D',
        'resultados' => 'https://www.sbs.gob.pe/app/retasas/paginas/RetasasResultados.aspx',
        'departamento' => ['codigo' => '15', 'nombre' => 'LIMA'],
        'tolerancia' => 0.10,
        'tasa_maxima' => 15,
        'salto_maximo' => 2,
        'cobertura_minima' => 0.8,
    ],

    'google' => [
        // Identificador de medición de Google Analytics 4: G-XXXXXXXXXX. Vacío: no se mide nada ni se muestra el aviso.
        'analytics' => preg_match('/^G-[A-Z0-9]{6,14}$/', (string) env('GOOGLE_ANALYTICS')) ? env('GOOGLE_ANALYTICS') : null,
        // Contenido de la etiqueta de verificación de Search Console, si no se verifica por DNS.
        'verificacion' => env('GOOGLE_VERIFICACION'),
    ],

    'alerta' => env('ALERTA_CORREO'),
    // Hash de la clave del panel, en base64. Se genera con: php artisan panel:clave
    'panel' => env('PANEL_CLAVE'),
];
