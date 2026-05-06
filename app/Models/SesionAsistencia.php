<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SesionAsistencia extends Model
{
    protected $fillable = [
        'user_id',
        'clase_id',
        'perimetro_id',
        'device_id',

        'hora_inicio_programada',
        'hora_fin_programada',
        'tolerancia_entrada_minutos',

        'latitud_entrada',
        'longitud_entrada',
        'precision_entrada',
        'hora_entrada_real',

        'latitud_salida',
        'longitud_salida',
        'precision_salida',
        'hora_salida_real',

        'intervalo_heartbeat_esperado',
        'total_heartbeats_esperados',

        'heartbeats_recibidos',
        'heartbeats_validos_dentro_perimetro',
        'heartbeats_invalidos_fuera_perimetro',

        'tiempo_valido_segundos',
        'tiempo_fuera_perimetro_segundos',

        'umbral_aprobacion_porcentaje',

        'estado',
        'resultado_asistencia',

        'observaciones',
        'metadata',
    ];

    protected $casts = [
        'hora_inicio_programada'           => 'datetime',
        'hora_fin_programada'              => 'datetime',
        'hora_entrada_real'                => 'datetime',
        'hora_salida_real'                 => 'datetime',

        'metadata'                         => 'array',

        'latitud_entrada'                  => 'decimal:8',
        'longitud_entrada'                 => 'decimal:8',

        'latitud_salida'                   => 'decimal:8',
        'longitud_salida'                  => 'decimal:8',

        'tiempo_valido_segundos'           => 'integer',
        'tiempo_fuera_perimetro_segundos'  => 'integer',
    ];
    protected $table = 'sesiones_asistencia';

    // ───────────────────────────────────────────────────────────
    // Relaciones
    // ───────────────────────────────────────────────────────────

    public function usuario(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function clase(): BelongsTo
    {
        return $this->belongsTo(Clase::class, 'clase_id');
    }

    public function perimetro(): BelongsTo
    {
        return $this->belongsTo(Perimetro::class, 'perimetro_id');
    }

    public function registros(): HasMany
    {
        return $this->hasMany(RegistroUbicacion::class, 'sesion_id');
    }

    // ───────────────────────────────────────────────────────────
    // Scopes
    // ───────────────────────────────────────────────────────────

    public function scopeActivas(Builder $query): Builder
    {
        return $query->where('estado', 'activa');
    }

    public function scopePendientes(Builder $query): Builder
    {
        return $query->where('estado', 'pendiente');
    }

    public function scopeCompletadas(Builder $query): Builder
    {
        return $query->where('estado', 'completada');
    }

    public function scopeAprobadas(Builder $query): Builder
    {
        return $query->where('resultado_asistencia', 'aprobada');
    }

    public function scopeRechazadas(Builder $query): Builder
    {
        return $query->whereIn('resultado_asistencia', [
            'rechazada_falta',
            'rechazada_ubicacion',
            'rechazada_dispositivo',
        ]);
    }

    // ───────────────────────────────────────────────────────────
    // Helpers
    // ───────────────────────────────────────────────────────────

    /**
     * Calcula porcentaje real de cumplimiento
     * basado en tiempo válido acumulado.
     */
    public function getPorcentajeCumplimiento(): float
    {
        $inicio = $this->hora_inicio_programada;
        $fin    = $this->hora_fin_programada;

        if (!$inicio || !$fin) {
            return 0;
        }

        $duracionTotal = $inicio->diffInSeconds($fin);

        if ($duracionTotal <= 0) {
            return 0;
        }

        return round(
            (($this->tiempo_valido_segundos ?? 0) / $duracionTotal) * 100,
            2
        );
    }

    /**
     * Verifica si cumple el umbral requerido.
     */
    public function cumpleUmbral(): bool
    {
        return $this->getPorcentajeCumplimiento()
            >= $this->umbral_aprobacion_porcentaje;
    }

    /**
     * Duración real entre entrada y salida.
     */
    public function getDuracionRealMinutos(): ?int
    {
        if (!$this->hora_entrada_real || !$this->hora_salida_real) {
            return null;
        }

        return (int) $this->hora_entrada_real
            ->diffInMinutes($this->hora_salida_real);
    }

    /**
     * Verifica si la sesión sigue activa.
     */
    public function estaActiva(): bool
    {
        return $this->estado === 'activa';
    }

    /**
     * Verifica si la asistencia fue aprobada.
     */
    public function fueAprobada(): bool
    {
        return $this->resultado_asistencia === 'aprobada';
    }

    /**
     * Tiempo válido acumulado en minutos.
     */
    public function tiempoValidoMinutos(): float
    {
        return round(
            ($this->tiempo_valido_segundos ?? 0) / 60,
            2
        );
    }
}
