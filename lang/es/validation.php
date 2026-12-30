<?php

return [
    'required' => 'Completa el campo :attribute.',
    'required_if' => 'Completa el campo :attribute.',
    'numeric' => 'El campo :attribute debe ser un número.',
    'integer' => 'El campo :attribute debe ser un número entero.',
    'date_format' => 'El campo :attribute debe ser una fecha válida.',
    'after_or_equal' => 'El campo :attribute no puede ser anterior al inicio.',
    'url' => 'El campo :attribute debe ser un enlace que empiece con https://.',
    'exists' => 'Elige una opción válida en :attribute.',
    'in' => 'Elige una opción válida en :attribute.',
    'min' => ['numeric' => 'El campo :attribute debe ser :min o más.', 'string' => 'El campo :attribute es muy corto.'],
    'max' => ['numeric' => 'El campo :attribute debe ser :max o menos.', 'string' => 'El campo :attribute no puede pasar de :max caracteres.'],
    'attributes' => [
        'entidad_id' => 'entidad', 'apertura_desde' => 'inicio de apertura', 'apertura_hasta' => 'fin de apertura', 'fuente_url' => 'fuente oficial',
        'enlace_apertura' => 'enlace de apertura', 'tasa_posterior' => 'tasa posterior', 'monto_minimo' => 'monto mínimo', 'tramos' => 'tasas', 'tope_saldo' => 'saldo máximo que gana la tasa',
    ],
];
