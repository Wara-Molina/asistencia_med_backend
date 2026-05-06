<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LogDesvinculacion extends Model
{
    protected $table = 'logs_desvinculacion';
    protected $fillable = [
        'user_id', 'admin_id', 'device_id_anterior', 'device_id_nuevo',
        'motivo', 'observaciones', 'ip_solicitud', 'ejecutado_en'
    ];

    protected $casts = [
        'ejecutado_en' => 'datetime',
    ];

    // Docente al que se le desvinculó
    public function usuario(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    // Administrador que autorizó
    public function admin(): BelongsTo
    {
        return $this->belongsTo(User::class, 'admin_id');
    }
}
