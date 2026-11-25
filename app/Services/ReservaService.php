<?php

namespace App\Services;

use App\Contracts\ReservaServiceInterface;
use App\Exceptions\ConflictoException;
use App\Exceptions\NoEncontradoException;
use App\Exceptions\SolicitudInvalidaException;
use App\Models\Mesa;
use App\Models\Reserva;
use DateTime;
use DateTimeZone;
use Illuminate\Database\Eloquent\Collection;

// Reglas de negocio de reservas: no pasado, no fuera_servicio, capacidad, no doble
class ReservaService implements ReservaServiceInterface
{
    private const ESTADOS = ['pendiente', 'confirmada', 'cancelada', 'finalizada'];

    // Lista con mesa incluida, orden fecha DESC hora DESC y filtros combinables
    public function listar(array $filtros): Collection
    {
        $consulta = Reserva::with('mesa')->orderByDesc('fecha')->orderByDesc('hora');

        if (!empty($filtros['fecha'])) {
            if (!$this->fechaValida($filtros['fecha'])) {
                throw new SolicitudInvalidaException('La fecha debe tener formato YYYY-MM-DD');
            }
            $consulta->where('fecha', $filtros['fecha']);
        }

        if (!empty($filtros['cliente'])) {
            $consulta->where('nombre_cliente', 'LIKE', '%' . $filtros['cliente'] . '%');
        }

        if (!empty($filtros['estado'])) {
            if (!in_array($filtros['estado'], self::ESTADOS, true)) {
                throw new SolicitudInvalidaException('El estado debe ser pendiente, confirmada, cancelada o finalizada');
            }
            $consulta->where('estado', $filtros['estado']);
        }

        if (!empty($filtros['mesa_id'])) {
            $consulta->where('mesa_id', (int) $filtros['mesa_id']);
        }

        return $consulta->get();
    }

    // Busca una reserva con su mesa
    public function obtener(int $id): Reserva
    {
        $reserva = Reserva::with('mesa')->find($id);

        if ($reserva === null) {
            throw new NoEncontradoException('Reserva no encontrada');
        }

        return $reserva;
    }

    // Crea reserva pendiente (o confirmada si se envia) validando todo el contrato
    public function crear(array $datos): Reserva
    {
        $nombre = trim((string) ($datos['nombre_cliente'] ?? ''));
        $telefono = trim((string) ($datos['telefono_cliente'] ?? ''));
        $fecha = $datos['fecha'] ?? null;
        $hora = $this->normalizarHora($datos['hora'] ?? null);
        $mesaId = filter_var($datos['mesa_id'] ?? null, FILTER_VALIDATE_INT);
        $cantidad = filter_var($datos['cantidad_personas'] ?? null, FILTER_VALIDATE_INT);

        if ($nombre === '' || $telefono === '' || $fecha === null || $hora === null || $mesaId === false) {
            throw new SolicitudInvalidaException('nombre_cliente, telefono_cliente, fecha, hora y mesa_id son obligatorios');
        }

        if ($cantidad === false || $cantidad < 1) {
            throw new SolicitudInvalidaException('La cantidad de personas debe ser mayor a cero');
        }

        $this->validarFechaHoraFutura($fecha, $hora);

        $mesa = Mesa::find($mesaId);
        if ($mesa === null) {
            throw new NoEncontradoException('Mesa no encontrada');
        }

        if ($mesa->estado === 'fuera_servicio') {
            throw new ConflictoException('No se puede reservar una mesa fuera de servicio');
        }

        if ($cantidad > (int) $mesa->capacidad) {
            throw new SolicitudInvalidaException('La cantidad supera la capacidad maxima de la mesa');
        }

        $this->validarNoDoble($mesaId, $fecha, $hora);

        $estado = $datos['estado'] ?? 'pendiente';
        if (!in_array($estado, ['pendiente', 'confirmada'], true)) {
            $estado = 'pendiente';
        }

        return Reserva::create([
            'nombre_cliente' => $nombre,
            'telefono_cliente' => $telefono,
            'cantidad_personas' => $cantidad,
            'fecha' => $fecha,
            'hora' => $hora,
            'observaciones' => $datos['observaciones'] ?? null,
            'estado' => $estado,
            'mesa_id' => $mesaId,
        ]);
    }

    // Edita fecha, hora, mesa, cantidad y observaciones; bloquea cancelada/finalizada
    public function actualizar(int $id, array $datos): Reserva
    {
        $reserva = $this->obtener($id);

        if (in_array($reserva->estado, ['cancelada', 'finalizada'], true)) {
            throw new ConflictoException('No se puede editar una reserva cancelada o finalizada');
        }

        $fecha = $datos['fecha'] ?? $reserva->fecha;
        $hora = array_key_exists('hora', $datos) ? $this->normalizarHora($datos['hora']) : $reserva->hora;
        $mesaId = array_key_exists('mesa_id', $datos)
            ? filter_var($datos['mesa_id'], FILTER_VALIDATE_INT)
            : (int) $reserva->mesa_id;
        $cantidad = array_key_exists('cantidad_personas', $datos)
            ? filter_var($datos['cantidad_personas'], FILTER_VALIDATE_INT)
            : (int) $reserva->cantidad_personas;

        if ($hora === null || $mesaId === false) {
            throw new SolicitudInvalidaException('Hora y mesa_id no validos');
        }

        if ($cantidad === false || $cantidad < 1) {
            throw new SolicitudInvalidaException('La cantidad de personas debe ser mayor a cero');
        }

        $this->validarFechaHoraFutura($fecha, $hora);

        $mesa = Mesa::find($mesaId);
        if ($mesa === null) {
            throw new NoEncontradoException('Mesa no encontrada');
        }

        if ($mesa->estado === 'fuera_servicio') {
            throw new ConflictoException('No se puede reservar una mesa fuera de servicio');
        }

        if ($cantidad > (int) $mesa->capacidad) {
            throw new SolicitudInvalidaException('La cantidad supera la capacidad maxima de la mesa');
        }

        $this->validarNoDoble($mesaId, $fecha, $hora, $id);

        $reserva->fecha = $fecha;
        $reserva->hora = $hora;
        $reserva->mesa_id = $mesaId;
        $reserva->cantidad_personas = $cantidad;

        if (array_key_exists('nombre_cliente', $datos)) {
            $reserva->nombre_cliente = trim((string) $datos['nombre_cliente']);
        }
        if (array_key_exists('telefono_cliente', $datos)) {
            $reserva->telefono_cliente = trim((string) $datos['telefono_cliente']);
        }
        if (array_key_exists('observaciones', $datos)) {
            $reserva->observaciones = $datos['observaciones'];
        }

        $reserva->save();

        return $reserva->fresh('mesa');
    }

    // Cambia estado pendiente/confirmada/cancelada/finalizada (permite historicos)
    public function cambiarEstado(int $id, array $datos): Reserva
    {
        $estado = $datos['estado'] ?? null;
        if (!in_array($estado, self::ESTADOS, true)) {
            throw new SolicitudInvalidaException('El estado debe ser pendiente, confirmada, cancelada o finalizada');
        }

        $reserva = $this->obtener($id);
        $reserva->estado = $estado;
        $reserva->save();

        return $reserva->fresh('mesa');
    }

    // Atajo para cancelar; bloquea si ya cerro
    public function cancelar(int $id): Reserva
    {
        $reserva = $this->obtener($id);

        if (in_array($reserva->estado, ['cancelada', 'finalizada'], true)) {
            throw new ConflictoException('La reserva ya esta cerrada');
        }

        $reserva->estado = 'cancelada';
        $reserva->save();

        return $reserva->fresh('mesa');
    }

    // Impide dos reservas pendiente/confirmada en misma mesa, fecha y hora
    private function validarNoDoble(int $mesaId, string $fecha, string $hora, ?int $excluirId = null): void
    {
        $consulta = Reserva::where('mesa_id', $mesaId)
            ->where('fecha', $fecha)
            ->where('hora', $hora)
            ->whereIn('estado', ['pendiente', 'confirmada']);

        if ($excluirId !== null) {
            $consulta->where('id', '!=', $excluirId);
        }

        if ($consulta->exists()) {
            throw new ConflictoException('Ya existe una reserva para esa mesa en la misma fecha y hora');
        }
    }

    // No permite fecha pasada ni hora pasada de hoy (America/Bogota)
    private function validarFechaHoraFutura(mixed $fecha, mixed $hora): void
    {
        if (!$this->fechaValida($fecha) || !$this->horaValida($hora)) {
            throw new SolicitudInvalidaException('Fecha u hora no validas (YYYY-MM-DD y HH:MM[:SS])');
        }

        $ahora = new DateTime('now', new DateTimeZone('America/Bogota'));
        $hoy = $ahora->format('Y-m-d');
        $horaActual = $ahora->format('H:i:s');

        if ($fecha < $hoy || ($fecha === $hoy && $hora <= $horaActual)) {
            throw new SolicitudInvalidaException('No se permiten reservas en fechas u horas pasadas');
        }
    }

    // Acepta HH:MM o HH:MM:SS y normaliza a HH:MM:SS
    private function normalizarHora(mixed $hora): ?string
    {
        if (!is_string($hora)) {
            return null;
        }

        $hora = trim($hora);
        if (preg_match('/^\d{2}:\d{2}$/', $hora) === 1) {
            $hora .= ':00';
        }

        return $this->horaValida($hora) ? $hora : null;
    }

    private function fechaValida(mixed $fecha): bool
    {
        if (!is_string($fecha)) {
            return false;
        }
        $obj = DateTime::createFromFormat('Y-m-d', $fecha);

        return $obj !== false && $obj->format('Y-m-d') === $fecha;
    }

    private function horaValida(mixed $hora): bool
    {
        if (!is_string($hora)) {
            return false;
        }
        $obj = DateTime::createFromFormat('H:i:s', $hora);

        return $obj !== false && $obj->format('H:i:s') === $hora;
    }
}
