<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BiometricAuthSession extends Model
{
    protected $table = 'biometric_auth_sessions';

    protected $fillable = [
        'user_id',
        'device_id',
        'autenticado_en',
        'expira_en',
        'valido',
    ];

    protected $casts = [
        'autenticado_en' => 'datetime',
        'expira_en'      => 'datetime',
        'valido'         => 'boolean',
    ];

    public function usuario(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function expirada(): bool
    {
        return now()->greaterThan($this->expira_en);
    }
}
