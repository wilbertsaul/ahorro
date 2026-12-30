<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

class Oferta extends Model
{
    protected $table = 'ofertas';

    protected $guarded = ['id'];

    protected $casts = [
        'tramos' => 'array', 'condiciones' => 'array', 'pasos' => 'array', 'evidencias' => 'array',
        'apertura_desde' => 'date', 'apertura_hasta' => 'date', 'duracion_hasta' => 'date', 'verificada_en' => 'datetime', 'verificacion_vence' => 'datetime',
        'tope_saldo' => 'float', 'monto_minimo' => 'float', 'mantenimiento' => 'float',
        'mantenimiento_gratis_desde' => 'float', 'tasa_posterior' => 'float', 'enlace_ok' => 'boolean',
    ];

    public function entidad(): BelongsTo
    {
        return $this->belongsTo(Entidad::class);
    }

    /** Única puerta de salida al sitio público: aprobada, abierta hoy y verificada hace poco. */
    public function scopePublicables(Builder $q): void
    {
        $hoy = now()->toDateString();
        $q->where('estado', 'aprobada')
            ->whereDate('apertura_desde', '<=', $hoy)
            ->where(fn ($w) => $w->whereNull('apertura_hasta')->orWhereDate('apertura_hasta', '>=', $hoy))
            ->where(fn ($w) => $w->whereNull('duracion_hasta')->orWhereDate('duracion_hasta', '>', $hoy))
            ->where('verificacion_vence', '>', now())
            ->whereHas('entidad', fn ($e) => $e->whereNotNull('autorizacion_verificada_en'));
    }

    /** @return string[] Lo que falta para poder publicarla. */
    public function falta(): array
    {
        return array_values(array_filter([
            ! $this->apertura_desde ? 'la fecha desde la que se puede abrir' : null,
            $this->duracion_tipo === 'no_informada' ? 'cuánto dura la tasa' : null,
            ! $this->tramos ? 'la tasa' : null,
            ! $this->pasos ? 'los pasos para abrirla' : null,
            ! $this->enlace_apertura ? 'el enlace de apertura' : null,
        ]));
    }

    /** Situación para el panel. Repite las reglas de publicables() y explica cuál no se cumple. */
    public function situacion(): array
    {
        $hoy = now()->startOfDay();

        return match (true) {
            $this->estado === 'descartada' => ['descartada', 'Descartada'],
            $this->apertura_hasta && $this->apertura_hasta->lt($hoy) => ['vencida', 'La apertura terminó el '.$this->apertura_hasta->format('d/m/Y')],
            $this->duracion_hasta && $this->duracion_hasta->lte($hoy) => ['vencida', 'La tasa terminó el '.$this->duracion_hasta->format('d/m/Y')],
            $this->estado !== 'aprobada' => $this->falta() ? ['revision', 'Incompleta. Falta: '.implode(', ', $this->falta())] : ['lista', 'Lista para aprobar'],
            ! $this->apertura_desde => ['sin-confirmar', 'Falta la fecha de inicio'],
            $this->apertura_desde->gt($hoy) => ['programada', 'Empieza el '.$this->apertura_desde->format('d/m/Y')],
            ! $this->entidad->autorizacion_verificada_en => ['sin-confirmar', 'Falta verificar la autorización de la SBS'],
            ! $this->verificacion_vence || $this->verificacion_vence->lte(now()) => ['sin-confirmar', 'Falta confirmar que siga vigente'],
            default => ['vigente', $this->porVencer() ? 'Publicada, por vencer' : 'Publicada'],
        };
    }

    /** El robot confirma por 48 horas y una persona por 7 días. Una verificación nunca acorta la anterior. */
    public function verificar(bool $persona = false): static
    {
        $vence = $persona ? now()->addDays(config('ahorro.dias_verificacion_persona')) : now()->addHours(config('ahorro.horas_verificacion'));

        return $this->fill([
            'verificada_en' => now(),
            'verificacion_vence' => $this->verificacion_vence?->gt($vence) ? $this->verificacion_vence : $vence,
        ]);
    }

    public function porVencer(): bool
    {
        return $this->apertura_hasta !== null && now()->startOfDay()->diffInDays($this->apertura_hasta) <= config('ahorro.dias_por_vencer');
    }

    /** Días que se paga la tasa a quien abre en la fecha dada. Null si la entidad no lo informa. */
    public function diasDeTasa(Carbon $abre, ?int $plazo = null): ?int
    {
        return match ($this->duracion_tipo) {
            'fecha' => max(0, (int) $abre->copy()->startOfDay()->diffInDays($this->duracion_hasta)),
            'dias' => $this->duracion_dias,
            // La tarifa regular no tiene fin publicado: se calcula para el tiempo que elige la persona.
            'plazo', 'regular' => $plazo,
            default => null,
        };
    }

    public function tasaPara(float $monto, ?int $plazo = null): ?float
    {
        foreach ($this->tramos as $t) {
            if (($t['plazo'] ?? null) === $plazo && $monto >= $t['desde'] && ($t['hasta'] === null || $monto <= $t['hasta'])) {
                return (float) $t['tasa'];
            }
        }

        return null;
    }
}
