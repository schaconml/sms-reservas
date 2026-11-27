<?php

namespace App\Middleware;

use App\Support\JsonResponse;
use Illuminate\Database\Capsule\Manager as Capsule;
use Psr\Http\Message\ResponseFactoryInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;

// Valida token contra la conexion auth (solo lectura) e inyecta auth_user (PSR-15)
class AuthMiddleware implements MiddlewareInterface
{
    public function __construct(
        private JsonResponse $json,
        private ResponseFactoryInterface $fabrica
    ) {
    }

    // Deja pasar OPTIONS porque el navegador no envia token en la peticion previa
    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        if ($request->getMethod() === 'OPTIONS') {
            return $handler->handle($request);
        }

        $token = $this->extraerToken($request->getHeaderLine('Authorization'));

        if ($token === '') {
            return $this->json->error($this->fabrica->createResponse(), 'No autorizado o sesion expirada', 401);
        }

        $usuario = Capsule::connection('auth')->table('usuarios')
            ->where('token', $token)
            ->where('sesion_activa', true)
            ->where('estado', 'activo')
            ->first();

        if ($usuario === null) {
            return $this->json->error($this->fabrica->createResponse(), 'No autorizado o sesion expirada', 401);
        }

        $request = $request->withAttribute('auth_user', [
            'id' => (int) $usuario->id,
            'nombre' => $usuario->nombre,
            'usuario' => $usuario->usuario,
            'correo' => $usuario->correo,
            'rol' => $usuario->rol,
        ]);

        return $handler->handle($request);
    }

    // Quita el prefijo "Bearer " si viene; si no hay cabecera retorna vacio
    private function extraerToken(string $cabecera): string
    {
        $cabecera = trim($cabecera);

        if (stripos($cabecera, 'Bearer ') === 0) {
            return trim(substr($cabecera, 7));
        }

        return '';
    }
}
