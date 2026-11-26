<?php

namespace App\Controllers;

use App\Contracts\ReservaServiceInterface;
use App\Exceptions\ReglaNegocioException;
use App\Support\JsonResponse;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;

// Traduce HTTP a llamadas del servicio y de vuelta a JSON (sin reglas de negocio)
class ReservaController
{
    public function __construct(
        private ReservaServiceInterface $servicio,
        private JsonResponse $json
    ) {
    }

    // GET /reservas?fecha=&cliente=&estado=&mesa_id=
    public function listar(Request $request, Response $response): Response
    {
        $q = $request->getQueryParams();

        $filtros = [
            'fecha' => isset($q['fecha']) && is_string($q['fecha']) ? $q['fecha'] : null,
            'cliente' => isset($q['cliente']) && is_string($q['cliente']) ? $q['cliente'] : null,
            'estado' => isset($q['estado']) && is_string($q['estado']) ? $q['estado'] : null,
            'mesa_id' => $q['mesa_id'] ?? null,
        ];

        return $this->ejecutar($response, 'Listado de reservas', fn() => $this->servicio->listar($filtros));
    }

    // GET /reservas/{id}
    public function obtener(Request $request, Response $response, array $args): Response
    {
        $id = (int) $args['id'];

        return $this->ejecutar($response, 'Reserva encontrada', fn() => $this->servicio->obtener($id));
    }

    // POST /reservas
    public function crear(Request $request, Response $response): Response
    {
        $datos = $this->leerCuerpo($request);

        return $this->ejecutar($response, 'Reserva creada correctamente', fn() => $this->servicio->crear($datos), 201);
    }

    // PUT /reservas/{id}
    public function actualizar(Request $request, Response $response, array $args): Response
    {
        $id = (int) $args['id'];
        $datos = $this->leerCuerpo($request);

        return $this->ejecutar($response, 'Reserva actualizada correctamente', fn() => $this->servicio->actualizar($id, $datos));
    }

    // PATCH /reservas/{id}/estado
    public function cambiarEstado(Request $request, Response $response, array $args): Response
    {
        $id = (int) $args['id'];
        $datos = $this->leerCuerpo($request);

        return $this->ejecutar($response, 'Estado de reserva actualizado', fn() => $this->servicio->cambiarEstado($id, $datos));
    }

    // PATCH /reservas/{id}/cancelar
    public function cancelar(Request $request, Response $response, array $args): Response
    {
        $id = (int) $args['id'];

        return $this->ejecutar($response, 'Reserva cancelada correctamente', fn() => $this->servicio->cancelar($id));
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
