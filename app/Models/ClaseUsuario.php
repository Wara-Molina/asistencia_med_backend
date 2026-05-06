<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\Pivot;

class ClaseUsuario extends Pivot
{
    protected $table = 'clase_usuario';

    public $incrementing = true; // Tiene $table->id()

    protected $fillable = [
        'clase_id',
        'user_id',
        'rol',
        'estado_asistencia',
        'justificacion',
        'justificado_por',
    ];

    protected $casts = [
        'rol'               => 'string',
        'estado_asistencia' => 'string',
    ];

    // ─── Relaciones ────────────────────────────────────────────

    public function clase(): BelongsTo
    {
        return $this->belongsTo(Clase::class, 'clase_id');
    }

    public function usuario(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    // Admin que justificó la ausencia
    public function justificador(): BelongsTo
    {
        return $this->belongsTo(User::class, 'justificado_por');
    }

    // ─── Helpers ───────────────────────────────────────────────

    public function estaPresente(): bool   { return $this->estado_asistencia === 'presente'; }
    public function estaAusente(): bool    { return $this->estado_asistencia === 'ausente'; }
    public function estaJustificado(): bool { return $this->estado_asistencia === 'justificado'; }
}
