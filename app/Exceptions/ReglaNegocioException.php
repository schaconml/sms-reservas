<?php

namespace App\Exceptions;

use RuntimeException;

// Base de errores esperados del dominio; el codigo es el estado HTTP que usa el controlador
class ReglaNegocioException extends RuntimeException
{
    public function __construct(string $mensaje, int $codigoHttp)
    {
        parent::__construct($mensaje, $codigoHttp);
    }
}
