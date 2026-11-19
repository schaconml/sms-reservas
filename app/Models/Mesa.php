<?php

namespace App\Models;

use DateTimeInterface;
use Illuminate\Database\Eloquent\Model;

// Modelo de la tabla mesas
class Mesa extends Model
{
    protected $table = 'mesas';

    protected $fillable = ['numero', 'capacidad', 'estado'];

    protected $casts = [
        'capacidad' => 'integer',
    ];

    // Las fechas salen como "2026-12-04 10:00:00" y no en formato ISO
    protected function serializeDate(DateTimeInterface $date): string
    {
        return $date->format('Y-m-d H:i:s');
    }
}
