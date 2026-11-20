<?php

namespace App\Models;

use DateTimeInterface;
use Illuminate\Database\Eloquent\Model;

// Modelo de la tabla reservas (cada reserva pertenece a una mesa)
class Reserva extends Model
{
    protected $table = 'reservas';

    protected $fillable = [
        'nombre_cliente', 'telefono_cliente', 'cantidad_personas',
        'fecha', 'hora', 'observaciones', 'estado', 'mesa_id',
    ];

    protected $casts = [
        'cantidad_personas' => 'integer',
        'mesa_id' => 'integer',
    ];

    // Relacion con la mesa asignada (se usa en listar/obtener con with('mesa'))
    public function mesa()
    {
        return $this->belongsTo(Mesa::class, 'mesa_id');
    }

    // Las fechas salen como "2026-12-04 10:00:00" y no en formato ISO
    protected function serializeDate(DateTimeInterface $date): string
    {
        return $date->format('Y-m-d H:i:s');
    }
}
