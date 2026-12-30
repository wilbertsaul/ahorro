<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Revision extends Model
{
    protected $table = 'revisiones';

    protected $guarded = ['id'];

    protected $casts = ['detalle' => 'array', 'atendida_en' => 'datetime'];

    public function entidad(): BelongsTo
    {
        return $this->belongsTo(Entidad::class);
    }

    public function oferta(): BelongsTo
    {
        return $this->belongsTo(Oferta::class);
    }

    /** La huella evita avisar dos veces de lo mismo. */
    public static function anotar(string $tipo, string $huella, string $mensaje, array $datos = []): self
    {
        return self::firstOrCreate(['tipo' => $tipo, 'huella' => hash('sha256', $huella)], ['mensaje' => mb_substr($mensaje, 0, 500)] + $datos);
    }
}
