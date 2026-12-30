<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

// Bancom publica dos fechas de fin para la misma tasa. Se muestra la más corta, que es la de su página de apertura.
return new class extends Migration
{
    public function up(): void
    {
        DB::table('ofertas')->where('clave', 'bancom-preferencial')->whereDate('duracion_hasta', '2027-05-31')->update([
            'duracion_hasta' => '2027-04-30',
            'condiciones' => json_encode(['En agencia la tasa es menor: 3.50 %', 'El banco publica dos fechas de fin de la tasa: 30/04/2027 y 31/05/2027. Mostramos la más corta'], JSON_UNESCAPED_UNICODE),
        ]);
    }

    public function down(): void {}
};
