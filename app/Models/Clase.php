<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Clase extends Model
{
    protected $fillable = [
        'nombre', 'perimetro_id', 'fecha', 'hora_inicio', 'hora_fin',
        'tolerancia_entrada_minutos', 'intervalo_heartbeat_segundos',
        'umbral_aprobacion_porcentaje', 'requiere_biometria', 'activo',
    ];

    protected $casts = [
        'fecha'              => 'date',
        'hora_inicio'        => 'datetime:H:i',
        'hora_fin'           => 'datetime:H:i',
        'requiere_biometria' => 'boolean',
        'activo'             => 'boolean',
    ];

    // ─── Relaciones ────────────────────────────────────────────

    public function perimetro(): BelongsTo
    {
        return $this->belongsTo(Perimetro::class, 'perimetro_id');
    }

    public function sesiones(): HasMany
    {
        return $this->hasMany(SesionAsistencia::class, 'clase_id');
    }

    public function usuarios(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'clase_usuario')
                    ->using(ClaseUsuario::class)
                    ->withPivot(['rol', 'estado_asistencia', 'justificacion', 'justificado_por'])
                    ->withTimestamps();
    }

    public function estudiantes(): BelongsToMany
    {
        return $this->usuarios()->wherePivot('rol', 'estudiante');
    }

    public function docentes(): BelongsToMany
    {
        return $this->usuarios()->wherePivot('rol', 'docente');
    }

    // ─── Scopes ────────────────────────────────────────────────

    public function scopeActivas($query)
    {
        return $query->where('activo', true);
    }

    public function scopeParaFecha($query, string $fecha)
    {
        return $query->whereDate('fecha', $fecha);
    }

    // ─── Helpers ───────────────────────────────────────────────

    public function totalPendientes(): int
    {
        return $this->usuarios()
                    ->wherePivot('estado_asistencia', 'pendiente')
                    ->count();
    }

    public function duracionSegundos(): int
{
    $inicio = \Carbon\Carbon::parse($this->hora_inicio);
    $fin    = \Carbon\Carbon::parse($this->hora_fin);

    return $inicio->diffInSeconds($fin);
}
}
