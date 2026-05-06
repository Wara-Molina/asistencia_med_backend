<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RegistroUbicacion extends Model
{
    protected $table = 'registros_ubicacion';
protected $fillable = [
    'sesion_id',
    'tipo',

    'latitud',
    'longitud',
    'altitud',
    'precision_metros',

    'dentro_perimetro',
    'precision_aceptable',

    'es_mock',
    'es_root',
    'es_emulador',

    'gps_activado',
    'internet_activo',

    'bateria_porcentaje',

    'registrado_en',
    'procesado_en',

    'metadata',
];

protected $casts = [
    'registrado_en'       => 'datetime',
    'procesado_en'        => 'datetime',

    'dentro_perimetro'    => 'boolean',
    'precision_aceptable' => 'boolean',

    'es_mock'             => 'boolean',
    'es_root'             => 'boolean',
    'es_emulador'         => 'boolean',

    'gps_activado'        => 'boolean',
    'internet_activo'     => 'boolean',

    'metadata'            => 'array',

    'latitud'             => 'decimal:8',
    'longitud'            => 'decimal:8',
    'altitud'             => 'decimal:2',
];

    // ─── Relaciones ────────────────────────────────────────────

    public function sesion(): BelongsTo
    {
        return $this->belongsTo(SesionAsistencia::class, 'sesion_id');
    }

    // ─── Scopes ────────────────────────────────────────────────

    public function scopeValidos($query)
    {
        return $query->where('dentro_perimetro', true)
                     ->where('precision_aceptable', true);
    }

    public function scopeInvalidos($query)
    {
        return $query->where('dentro_perimetro', false)
                     ->orWhere('precision_aceptable', false);
    }

    // ✅ NUEVOS scopes por tipo
    public function scopeEntradas($query)   { return $query->where('tipo', 'entrada'); }
    public function scopeHeartbeats($query) { return $query->where('tipo', 'heartbeat'); }
    public function scopeSalidas($query)    { return $query->where('tipo', 'salida'); }
    public function scopeMocks($query)      { return $query->where('es_mock', true); }
}
