<?php
// app/Models/SincronizacionOffline.php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SincronizacionOffline extends Model
{
    protected $table = 'sincronizaciones_offline';

    protected $fillable = [
        'sesion_id', 'user_id', 'device_id',
        'registros', 'total_registros',
        'registros_procesados', 'registros_rechazados',
        'estado', 'error', 'recibido_en', 'procesado_en',
    ];

    protected $casts = [
        'registros'    => 'array',
        'recibido_en'  => 'datetime',
        'procesado_en' => 'datetime',
    ];

    public function sesion(): BelongsTo
    {
        return $this->belongsTo(SesionAsistencia::class, 'sesion_id');
    }

    public function usuario(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function scopePendientes($query)
    {
        return $query->where('estado', 'pendiente');
    }
}
