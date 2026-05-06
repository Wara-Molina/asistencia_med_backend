<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;

class Perimetro extends Model
{
    protected $fillable = [
        'nombre', 'latitud_centro', 'longitud_centro', 'radio_metros',
        'altitud_centro', 'usar_3d', 'activo', 'descripcion', 'institucion',
        // ✅ Nuevos para polígonos QGIS
        'tipo_perimetro', 'poligono_coordenadas',
    ];

    protected $casts = [
        'usar_3d'              => 'boolean',
        'activo'               => 'boolean',
        'latitud_centro'       => 'decimal:8',
        'longitud_centro'      => 'decimal:8',
        'altitud_centro'       => 'decimal:2',
        'poligono_coordenadas' => 'array', // ✅ GeoJSON de QGIS
    ];

    // ─── Relaciones ────────────────────────────────────────────

    public function clases(): HasMany
    {
        return $this->hasMany(Clase::class, 'perimetro_id');
    }

    public function sesiones(): HasMany
    {
        return $this->hasMany(SesionAsistencia::class, 'perimetro_id');
    }

    // ─── Scopes ────────────────────────────────────────────────

    public function scopeActivos($query)
    {
        return $query->where('activo', true);
    }

    public function scopePorInstitucion($query, string $institucion)
    {
        return $query->where('institucion', $institucion);
    }

public function contienePunto(float $lat, float $lng): bool
{
    $result = DB::selectOne("
        SELECT ST_Contains(
            geocerca,
            ST_SetSRID(
                ST_MakePoint(?, ?),
                4326
            )
        ) as dentro
        FROM perimetros
        WHERE id = ?
    ", [
        $lng,
        $lat,
        $this->id
    ]);

    return (bool) ($result->dentro ?? false);
}

}
