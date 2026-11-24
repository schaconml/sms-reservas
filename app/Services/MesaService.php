<?php

namespace App\Services;

use App\Contracts\MesaServiceInterface;
use App\Exceptions\ConflictoException;
use App\Exceptions\NoEncontradoException;
use App\Exceptions\ProhibidoException;
use App\Exceptions\SolicitudInvalidaException;
use App\Models\Mesa;
use Illuminate\Database\Eloquent\Collection;

// Reglas de negocio de mesas: unica, capacidad > 0, fuera_servicio solo admin
class MesaService implements MesaServiceInterface
{
    private const ESTADOS = ['disponible', 'reservada', 'ocupada', 'fuera_servicio'];

    // Lista ordenada por id ASC con filtros opcionales estado y capacidad_min
    public function listar(?string $estado, ?int $capacidadMin): Collection
    {
        $consulta = Mesa::query()->orderBy('id');

        if ($estado !== null && $estado !== '') {
            if (!in_array($estado, self::ESTADOS, true)) {
                throw new SolicitudInvalidaException('El estado debe ser disponible, reservada, ocupada o fuera_servicio');
            }
            $consulta->where('estado', $estado);
        }

        if ($capacidadMin !== null) {
            if ($capacidadMin < 1) {
                throw new SolicitudInvalidaException('La capacidad minima debe ser mayor a cero');
            }
            $consulta->where('capacidad', '>=', $capacidadMin);
        }

        return $consulta->get();
    }

    // Busca una mesa; lo reutilizan otros metodos
    public function obtener(int $id): Mesa
    {
        $mesa = Mesa::find($id);

        if ($mesa === null) {
            throw new NoEncontradoException('Mesa no encontrada');
        }

        return $mesa;
    }

    // Crea mesa con numero unico y capacidad > 0
    public function crear(array $datos): Mesa
    {
        $numero = trim((string) ($datos['numero'] ?? ''));
        if ($numero === '') {
            throw new SolicitudInvalidaException('El numero de mesa es obligatorio');
        }

        if (Mesa::where('numero', $numero)->exists()) {
            throw new ConflictoException('Ya existe una mesa con ese numero');
        }

        $capacidad = filter_var($datos['capacidad'] ?? null, FILTER_VALIDATE_INT);
        if ($capacidad === false || $capacidad < 1) {
            throw new SolicitudInvalidaException('La capacidad debe ser mayor a cero');
        }

        $estado = $datos['estado'] ?? 'disponible';
        if (!in_array($estado, self::ESTADOS, true)) {
            throw new SolicitudInvalidaException('El estado debe ser disponible, reservada, ocupada o fuera_servicio');
        }

        return Mesa::create(['numero' => $numero, 'capacidad' => $capacidad, 'estado' => $estado]);
    }

    // Edita numero, capacidad y estado validando unicidad
    public function actualizar(int $id, array $datos): Mesa
    {
        $mesa = $this->obtener($id);

        if (array_key_exists('numero', $datos)) {
            $numero = trim((string) $datos['numero']);
            if ($numero === '') {
                throw new SolicitudInvalidaException('El numero de mesa no puede estar vacio');
            }
            if (Mesa::where('numero', $numero)->where('id', '!=', $id)->exists()) {
                throw new ConflictoException('Ya existe una mesa con ese numero');
            }
            $mesa->numero = $numero;
        }

        if (array_key_exists('capacidad', $datos)) {
            $capacidad = filter_var($datos['capacidad'], FILTER_VALIDATE_INT);
            if ($capacidad === false || $capacidad < 1) {
                throw new SolicitudInvalidaException('La capacidad debe ser mayor a cero');
            }
            $mesa->capacidad = $capacidad;
        }

        if (array_key_exists('estado', $datos)) {
            if (!in_array($datos['estado'], self::ESTADOS, true)) {
                throw new SolicitudInvalidaException('El estado debe ser disponible, reservada, ocupada o fuera_servicio');
            }
            $mesa->estado = $datos['estado'];
        }

        $mesa->save();

        return $mesa->fresh();
    }

    // Cambia solo el estado; fuera_servicio exige rol administrador
    public function cambiarEstado(int $id, array $datos, array $auth): Mesa
    {
        $estado = $datos['estado'] ?? null;
        if (!in_array($estado, self::ESTADOS, true)) {
            throw new SolicitudInvalidaException('El estado debe ser disponible, reservada, ocupada o fuera_servicio');
        }

        if ($estado === 'fuera_servicio' && ($auth['rol'] ?? '') !== 'administrador') {
            throw new ProhibidoException('Solo un administrador puede poner mesas fuera de servicio');
        }

        $mesa = $this->obtener($id);
        $mesa->estado = $estado;
        $mesa->save();

        return $mesa->fresh();
    }
}
