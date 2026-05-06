<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasFactory, Notifiable, HasApiTokens;

    protected $fillable = [
        'name', 'email', 'password',
        'rol', 'codigo_institucional', 'telefono', 'activo',
    ];

    protected $hidden = [
        'password', 'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password'          => 'hashed',
            'activo'            => 'boolean',
        ];
    }

    // ─── Relaciones ────────────────────────────────────────────

    public function dispositivo(): HasOne
    {
        return $this->hasOne(Dispositivo::class, 'user_id');
    }

    // ✅ CORREGIDO: usando ClaseUsuario como pivot + relación correcta
    public function clases(): BelongsToMany
    {
        return $this->belongsToMany(Clase::class, 'clase_usuario')
                    ->using(ClaseUsuario::class)
                    ->withPivot(['rol', 'estado_asistencia', 'justificacion', 'justificado_por'])
                    ->withTimestamps();
    }

    public function sesiones(): HasMany
    {
        return $this->hasMany(SesionAsistencia::class, 'user_id');
    }

    public function logsDesvinculacion(): HasMany
    {
        return $this->hasMany(LogDesvinculacion::class, 'user_id');
    }

    public function desvinculacionesAutorizadas(): HasMany
    {
        return $this->hasMany(LogDesvinculacion::class, 'admin_id');
    }

    // ─── Scopes ────────────────────────────────────────────────

    public function scopeActivos($query)
    {
        return $query->where('activo', true);
    }

    public function scopePorRol($query, string $rol)
    {
        return $query->where('rol', $rol);
    }

    // ─── Helpers ───────────────────────────────────────────────

    public function esAdmin(): bool      { return $this->rol === 'admin'; }
    public function esDocente(): bool    { return $this->rol === 'docente'; }
    public function esEstudiante(): bool { return $this->rol === 'estudiante'; }

public function getIniciales(): string
{
    $parts = explode(' ', trim($this->name));

    if (count($parts) >= 2) {
        return strtoupper($parts[0][0] . $parts[1][0]);
    }

    return strtoupper($this->name[0] ?? '?');
}
}
