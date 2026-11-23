<?php

namespace App\Contracts;

use App\Models\Reserva;
use Illuminate\Database\Eloquent\Collection;

// Operaciones de reservas que el controlador necesita (SOLID: ISP + DIP)
interface ReservaServiceInterface
{
    // Filtros: fecha, cliente, estado, mesa_id
    public function listar(array $filtros): Collection;

    public function obtener(int $id): Reserva;

    public function crear(array $datos): Reserva;

    public function actualizar(int $id, array $datos): Reserva;

    public function cambiarEstado(int $id, array $datos): Reserva;

    public function cancelar(int $id): Reserva;
}
