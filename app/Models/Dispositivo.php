<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Dispositivo extends Model
{
protected $fillable = [
    'user_id',
    'device_id',

    'modelo',
    'version_android',
    'version_app',
    'fabricante',

    'ultimo_login_ip',
    'ultimo_login_at',

    'firebase_token',

    'ultima_sincronizacion_info',
    'vinculado_en',

    'activo',
];

protected $casts = [
    'ultima_sincronizacion_info' => 'datetime',
    'vinculado_en'               => 'datetime',
    'ultimo_login_at'            => 'datetime',
    'activo'                     => 'boolean',
];

    // ─── Relaciones ────────────────────────────────────────────

    public function usuario(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    // ✅ NUEVA: sesiones registradas desde este dispositivo
    public function sesiones(): HasMany
    {
        return $this->hasMany(SesionAsistencia::class, 'device_id', 'device_id');
    }

    // ─── Scopes ────────────────────────────────────────────────

    public function scopeActivos($query)
    {
        return $query->where('activo', true);
    }
}
