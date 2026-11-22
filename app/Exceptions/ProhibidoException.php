<?php

namespace App\Exceptions;

// Sin permiso de administrador (403)
class ProhibidoException extends ReglaNegocioException
{
    public function __construct(string $mensaje = 'Acceso prohibido')
    {
        parent::__construct($mensaje, 403);
    }
}
