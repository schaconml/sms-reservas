<?php

namespace App\Controllers;

use App\Contracts\MesaServiceInterface;
use App\Exceptions\ReglaNegocioException;
use App\Support\JsonResponse;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;

// Traduce HTTP a llamadas del servicio y de vuelta a JSON (sin reglas de negocio)
class MesaController
{
    public function __construct(
        private MesaServiceInterface $servicio,
        private JsonResponse $json
    ) {
    }

    // GET /mesas?estado=&capacidad_min=
    public function listar(Request $request, Response $response): Response
    {
        $q = $request->getQueryParams();
        $estado = isset($q['estado']) && is_string($q['estado']) ? $q['estado'] : null;
        $capacidadMin = isset($q['capacidad_min']) ? filter_var($q['capacidad_min'], FILTER_VALIDATE_INT) : null;

        return $this->ejecutar($response, 'Listado de mesas', fn() => $this->servicio->listar($estado, $capacidadMin ?: null));
    }

    // GET /mesas/{id}
    public function obtener(Request $request, Response $response, array $args): Response
    {
        $id = (int) $args['id'];

        return $this->ejecutar($response, 'Mesa encontrada', fn() => $this->servicio->obtener($id));
    }

    // POST /mesas (solo administrador por RoleMiddleware)
    public function crear(Request $request, Response $response): Response
    {
        $datos = $this->leerCuerpo($request);

        return $this->ejecutar($response, 'Mesa creada correctamente', fn() => $this->servicio->crear($datos), 201);
    }

    // PUT /mesas/{id} (solo administrador por RoleMiddleware)
    public function actualizar(Request $request, Response $response, array $args): Response
    {
        $id = (int) $args['id'];
        $datos = $this->leerCuerpo($request);

        return $this->ejecutar($response, 'Mesa actualizada correctamente', fn() => $this->servicio->actualizar($id, $datos));
    }

    // PATCH /mesas/{id}/estado (ambos roles; fuera_servicio lo valida el servicio)
    public function cambiarEstado(Request $request, Response $response, array $args): Response
    {
        $id = (int) $args['id'];
        $datos = $this->leerCuerpo($request);
        $auth = $request->getAttribute('auth_user', []);

        return $this->ejecutar($response, 'Estado de mesa actualizado', fn() => $this->servicio->cambiarEstado($id, $datos, $auth));
    }

    // Devuelve el cuerpo JSON como arreglo (vacio si no vino o no era valido)
    private function leerCuerpo(Request $request): array
    {
        $cuerpo = $request->getParsedBody();

        return is_array($cuerpo) ? $cuerpo : [];
    }

    // Corre la accion del servicio y convierte errores de dominio en JSON de error
    private function ejecutar(Response $response, string $mensaje, callable $accion, int $estado = 200): Response
    {
        try {
            $data = $accion();
        } catch (ReglaNegocioException $e) {
            return $this->json->error($response, $e->getMessage(), $e->getCode());
        }

        return $this->json->exito($response, $mensaje, $data, $estado);
    }
}
