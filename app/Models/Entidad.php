<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Entidad extends Model
{
    public const TIPOS = ['banco' => 'Banco', 'financiera' => 'Financiera', 'caja_municipal' => 'Caja municipal', 'caja_rural' => 'Caja rural'];

    protected $table = 'entidades';

    protected $guarded = ['id'];

    protected $casts = ['dominios' => 'array', 'documentos' => 'array', 'autorizacion_verificada_en' => 'date'];

    public function ofertas(): HasMany
    {
        return $this->hasMany(Oferta::class);
    }

    /** Solo https y solo en los dominios oficiales registrados o sus subdominios. */
    public function esOficial(?string $url): bool
    {
        $p = parse_url((string) $url);
        if (($p['scheme'] ?? '') !== 'https' || empty($p['host']) || isset($p['user'])) {
            return false;
        }
        $host = strtolower($p['host']);
        foreach ($this->dominios as $d) {
            if ($host === $d || str_ends_with($host, '.'.$d)) {
                return true;
            }
        }

        return false;
    }
}
