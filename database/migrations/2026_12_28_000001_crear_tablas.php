<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('entidades', function (Blueprint $t) {
            $t->id();
            $t->string('nombre', 120);
            $t->string('slug', 80)->unique();
            $t->string('tipo', 20);
            $t->string('nombre_sbs', 120)->nullable()->unique();
            $t->json('dominios');
            $t->string('pagina_tarifas', 500)->nullable();
            $t->json('documentos')->nullable();
            $t->date('autorizacion_verificada_en')->nullable();
            $t->timestamps();
        });

        Schema::create('ofertas', function (Blueprint $t) {
            $t->id();
            $t->foreignId('entidad_id')->constrained('entidades');
            $t->string('clave', 80)->unique();
            $t->string('nombre', 120);
            $t->string('producto', 10);
            $t->string('moneda', 3)->default('PEN');
            $t->string('canal', 120)->nullable();
            // [{desde, hasta, tasa, plazo?}]
            $t->json('tramos');
            // Saldo hasta el que se paga la tasa. El exceso no gana.
            $t->decimal('tope_saldo', 14, 2)->nullable();
            $t->decimal('monto_minimo', 14, 2)->default(0);
            $t->decimal('mantenimiento', 8, 2)->default(0);
            $t->decimal('mantenimiento_gratis_desde', 14, 2)->nullable();
            // Periodo 1: hasta cuándo se puede abrir.
            $t->date('apertura_desde')->nullable();
            $t->date('apertura_hasta')->nullable();
            $t->string('cupo', 200)->nullable();
            // Periodo 2: hasta cuándo se paga la tasa. fecha | dias | plazo | no_informada
            $t->string('duracion_tipo', 12);
            $t->date('duracion_hasta')->nullable();
            $t->unsignedSmallInteger('duracion_dias')->nullable();
            $t->decimal('tasa_posterior', 6, 3)->nullable();
            $t->json('condiciones')->nullable();
            $t->string('requisitos', 300)->nullable();
            $t->json('pasos')->nullable();
            $t->string('enlace_apertura', 500)->nullable();
            $t->string('texto_enlace', 60)->nullable();
            $t->string('fuente_url', 500);
            // Textos que deben seguir en la fuente para dar la oferta por verificada.
            $t->json('evidencias')->nullable();
            $t->string('estado', 12)->default('pendiente');
            $t->boolean('enlace_ok')->default(true);
            $t->dateTime('verificada_en')->nullable();
            $t->text('nota')->nullable();
            $t->timestamps();
            $t->index(['producto', 'estado']);
        });

        Schema::create('revisiones', function (Blueprint $t) {
            $t->id();
            $t->foreignId('entidad_id')->nullable()->constrained('entidades');
            $t->foreignId('oferta_id')->nullable()->constrained('ofertas');
            $t->string('tipo', 20);
            $t->string('huella', 64);
            $t->string('mensaje', 500);
            $t->json('detalle')->nullable();
            $t->string('url', 500)->nullable();
            $t->dateTime('atendida_en')->nullable();
            $t->timestamps();
            $t->unique(['tipo', 'huella']);
            $t->index('atendida_en');
        });

        Schema::create('tasas_sbs', function (Blueprint $t) {
            $t->id();
            $t->date('fecha');
            $t->string('entidad', 120);
            $t->string('producto', 80);
            $t->string('condicion', 160);
            $t->decimal('monto', 14, 2)->nullable();
            $t->unsignedSmallInteger('plazo')->nullable();
            $t->decimal('trea', 7, 3);
            $t->decimal('trea_maxima', 7, 3)->nullable();
            $t->decimal('monto_final', 14, 2)->nullable();
            $t->boolean('valida');
            $t->string('motivo', 200)->nullable();
            $t->timestamps();
            $t->unique(['fecha', 'entidad', 'condicion']);
        });

        Schema::create('ejecuciones', function (Blueprint $t) {
            $t->id();
            $t->string('tarea', 20);
            $t->dateTime('iniciada_en');
            $t->dateTime('terminada_en')->nullable();
            $t->boolean('correcta')->nullable();
            $t->json('detalle')->nullable();
            $t->index(['tarea', 'iniciada_en']);
        });
    }

    public function down(): void
    {
        foreach (['ejecuciones', 'tasas_sbs', 'revisiones', 'ofertas', 'entidades'] as $tabla) {
            Schema::dropIfExists($tabla);
        }
    }
};
