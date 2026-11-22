<?php

namespace App\Exceptions;

// Conflicto de negocio: duplicado, fuera de servicio, doble reserva (409)
class ConflictoException extends ReglaNegocioException
{
    public function __construct(string $mensaje)
    {
        parent::__construct($mensaje, 409);
    }
}
