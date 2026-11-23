<?php

namespace App\Contracts;

use App\Models\Mesa;
use Illuminate\Database\Eloquent\Collection;

// Operaciones de mesas que el controlador necesita (SOLID: ISP + DIP)
interface MesaServiceInterface
{
    public function listar(?string $estado, ?int $capacidadMin): Collection;

    public function obtener(int $id): Mesa;

    public function crear(array $datos): Mesa;

    public function actualizar(int $id, array $datos): Mesa;

    // Cambiar estado; fuera_servicio solo administrador (se valida con auth_user)
    public function cambiarEstado(int $id, array $datos, array $auth): Mesa;
}
