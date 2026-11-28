<?php

namespace App\Middleware;

use App\Support\JsonResponse;
use Psr\Http\Message\ResponseFactoryInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;

// Valida que el rol del usuario este permitido; si no, responde 403 (PSR-15)
class RoleMiddleware implements MiddlewareInterface
{
    public function __construct(
        private JsonResponse $json,
        private ResponseFactoryInterface $fabrica,
        private array $rolesPermitidos
    ) {
    }

    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        $auth = $request->getAttribute('auth_user');

        if (!is_array($auth) || !in_array($auth['rol'] ?? '', $this->rolesPermitidos, true)) {
            return $this->json->error($this->fabrica->createResponse(), 'Acceso prohibido', 403);
        }

        return $handler->handle($request);
    }
}
