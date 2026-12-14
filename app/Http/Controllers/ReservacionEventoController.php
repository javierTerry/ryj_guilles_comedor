<?php

namespace App\Http\Controllers;

use App\Models\Empleado;
use App\Models\EventoEspecial;
use App\Models\EventoEspecialHorario;
use App\Models\Reservacion;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;

class ReservacionEventoController extends Controller
{
    private function isPocMode(): bool
    {
        return !config('app.require_reservation', false);
    }

    /**
     * Muestra el submenú público de reservaciones para Eventos Especiales habilitados.
     * Al terminar el periodo especial (fechas < hoy) o deshabilitarse, deja de mostrarse automáticamente.
     */
    public function create(Request $request): View
    {
        $timezone = config('app.timezone', 'America/Mexico_City');
        $today = Carbon::today($timezone)->toDateString();
        $now = Carbon::now($timezone);
        $isPoc = $this->isPocMode();

        // Obtener únicamente eventos activos, habilitados y con fechas vigentes (>= hoy)
        $eventosDisponibles = EventoEspecial::with('horarios')
            ->habilitado()
            ->where('fecha_fin', '>=', $today)
            ->orderBy('fecha_inicio')
            ->get()
            ->map(function (EventoEspecial $ev) use ($today) {
                $fechasVigentes = array_values(array_filter(
                    $ev->fechas_lista,
                    fn (string $d) => $d >= $today
                ));
                $ev->setAttribute('fechas_vigentes', $fechasVigentes);

                return $ev;
            })
            ->filter(fn (EventoEspecial $ev) => !empty($ev->getAttribute('fechas_vigentes')))
            ->values();

        $eventoSeleccionado = null;
        $fechaSeleccionada = null;
        $ventanaAbierta = false;
        $horariosDisponibles = [];

        if ($eventosDisponibles->isNotEmpty()) {
            $requestedEventoId = (int) $request->query('evento_id', 0);
            $eventoSeleccionado = $eventosDisponibles->firstWhere('id', $requestedEventoId) ?? $eventosDisponibles->first();

            $fechasAutorizadas = $eventoSeleccionado->getAttribute('fechas_vigentes');
            $requestedFecha = (string) $request->query('fecha', $fechasAutorizadas[0]);
            $fechaSeleccionada = in_array($requestedFecha, $fechasAutorizadas, true)
                ? $requestedFecha
                : $fechasAutorizadas[0];

            $ventanaAbierta = $isPoc || $eventoSeleccionado->isWithinReservationWindow($now);
            $isToday = ($fechaSeleccionada === $today);
            $horaActual = $now->format('H:i');

            // Contar reservaciones activas por horario en la fecha seleccionada (1 sola consulta agrupada)
            $conteosPorHorario = Reservacion::selectRaw('evento_especial_horario_id, count(*) as total')
                ->where('evento_especial_id', $eventoSeleccionado->id)
                ->where('fecha', $fechaSeleccionada)
                ->where('estatus', 'activa')
                ->groupBy('evento_especial_horario_id')
                ->pluck('total', 'evento_especial_horario_id');

            foreach ($eventoSeleccionado->horarios as $horario) {
                $reservados = (int) ($conteosPorHorario[$horario->id] ?? 0);
                $libres = max(0, $horario->cupo - $reservados);
                $horarioExpiradoHoy = !$isPoc && $isToday && ($horaActual >= $horario->hora_fin);
                $habilitadoSlot = $ventanaAbierta && $libres > 0 && !$horarioExpiradoHoy;

                $mensaje = "{$libres} de {$horario->cupo} libres";
                if (!$ventanaAbierta) {
                    $mensaje = "Reservas: {$eventoSeleccionado->hora_apertura_reservas} - {$eventoSeleccionado->hora_cierre_reservas}";
                } elseif ($horarioExpiradoHoy) {
                    $mensaje = 'Horario finalizado';
                } elseif ($libres <= 0) {
                    $mensaje = "Cupo lleno ({$horario->cupo}/{$horario->cupo})";
                }

                $horariosDisponibles[] = [
                    'id' => $horario->id,
                    'hora_inicio' => $horario->hora_inicio,
                    'hora_fin' => $horario->hora_fin,
                    'etiqueta' => $horario->etiqueta ?: "{$horario->hora_inicio} a {$horario->hora_fin}",
                    'rango' => "{$horario->hora_inicio} - {$horario->hora_fin}",
                    'cupo' => $horario->cupo,
                    'reservados' => $reservados,
                    'libres' => $libres,
                    'habilitado' => $habilitadoSlot,
                    'mensaje' => $mensaje,
                ];
            }
        }

        return view('reservaciones.eventos', [
            'eventosDisponibles' => $eventosDisponibles,
            'eventoSeleccionado' => $eventoSeleccionado,
            'fechaSeleccionada' => $fechaSeleccionada,
            'ventanaAbierta' => $ventanaAbierta,
            'horariosDisponibles' => $horariosDisponibles,
            'today' => $today,
            'isPoc' => $isPoc,
        ]);
    }

    /**
     * Pre-validación AJAX de colaborador antes de confirmar reservación de Evento Especial.
     */
    public function validarEmpleado(Request $request, string $numeroEmpleado): JsonResponse
    {
        $timezone = config('app.timezone', 'America/Mexico_City');
        $correo = strtolower(trim((string) $request->query('correo', '')));
        $fecha = trim((string) $request->query('fecha', ''));
        $eventoId = (int) $request->query('evento_id', 0);

        $empleado = Empleado::where('numero_empleado', $numeroEmpleado)->first();

        if (!$empleado || strtolower(trim((string) $empleado->correo)) !== $correo) {
            return response()->json([
                'success' => false,
                'message' => 'El número de empleado o correo no pertenecen al registro.',
            ]);
        }

        if (!$empleado->activo) {
            return response()->json([
                'success' => false,
                'message' => 'El colaborador se encuentra inactivo. Comuníquese con administración.',
            ]);
        }

        $existente = Reservacion::where('empleado_id', $empleado->id)
            ->where('fecha', $fecha)
            ->where('estatus', 'activa')
            ->first();

        if ($existente) {
            $formattedDate = $fecha ? Carbon::parse($fecha, $timezone)->format('d/m/Y') : '';

            return response()->json([
                'success' => false,
                'already_reserved' => true,
                'message' => "El colaborador {$empleado->nombre} ya cuenta con una reservación activa para el {$formattedDate} ({$existente->hora}).",
            ]);
        }

        return response()->json([
            'success' => true,
            'nombre' => $empleado->nombre,
            'evento_id' => $eventoId,
        ]);
    }

    /**
     * Registra una reservación en un Evento Especial validando estrictamente fechas, ventana y cupo.
     */
    public function store(Request $request): RedirectResponse
    {
        $timezone = config('app.timezone', 'America/Mexico_City');
        $today = Carbon::today($timezone)->toDateString();
        $now = Carbon::now($timezone);
        $isPoc = $this->isPocMode();

        $request->merge([
            'numero_empleado' => $request->filled('numero_empleado') ? trim((string) $request->input('numero_empleado')) : null,
            'correo' => $request->filled('correo') ? strtolower(trim((string) $request->input('correo'))) : null,
            'fecha' => $request->filled('fecha') ? trim((string) $request->input('fecha')) : null,
        ]);

        $validated = $request->validate([
            'evento_especial_id' => ['required', 'integer', 'exists:eventos_especiales,id'],
            'evento_especial_horario_id' => ['required', 'integer', 'exists:evento_especial_horarios,id'],
            'fecha' => ['required', 'date_format:Y-m-d'],
            'numero_empleado' => ['required', 'numeric', 'digits_between:1,10'],
            'correo' => ['required', 'email', 'max:255'],
        ], [
            'evento_especial_id.required' => 'Debes seleccionar un evento especial.',
            'evento_especial_horario_id.required' => 'Debes seleccionar un horario autorizado.',
            'fecha.required' => 'Debes seleccionar una fecha autorizada.',
            'numero_empleado.required' => 'El número de colaborador es obligatorio.',
            'correo.required' => 'El correo electrónico es obligatorio.',
        ]);

        /** @var EventoEspecial|null $evento */
        $evento = EventoEspecial::with('horarios')->find($validated['evento_especial_id']);
        if (!$evento || !$evento->isHabilitadoParaReservas()) {
            Log::channel('eventos_especiales')->warning('Intento de reservar en evento especial no habilitado', [
                'evento_id' => $validated['evento_especial_id'],
                'numero_empleado' => $validated['numero_empleado'],
            ]);

            return redirect()->route('reservaciones.eventos.create')
                ->with('error', 'Este evento especial no se encuentra habilitado para reservaciones.');
        }

        $fecha = $validated['fecha'];
        if ($fecha < $today || !$evento->coversDate($fecha)) {
            return redirect()->route('reservaciones.eventos.create', ['evento_id' => $evento->id])
                ->withInput()
                ->with('error', 'La fecha seleccionada no está autorizada dentro de este evento especial.');
        }

        // Impedir reservas fuera de la ventana temporal configurada
        if (!$isPoc && !$evento->isWithinReservationWindow($now)) {
            return redirect()->route('reservaciones.eventos.create', ['evento_id' => $evento->id, 'fecha' => $fecha])
                ->withInput()
                ->with('error', "Las reservaciones para este evento solo están abiertas de {$evento->hora_apertura_reservas} a {$evento->hora_cierre_reservas}.");
        }

        /** @var EventoEspecialHorario|null $horario */
        $horario = $evento->horarios->firstWhere('id', (int) $validated['evento_especial_horario_id']);
        if (!$horario) {
            return redirect()->route('reservaciones.eventos.create', ['evento_id' => $evento->id, 'fecha' => $fecha])
                ->withInput()
                ->with('error', 'El horario seleccionado no pertenece a este evento especial.');
        }

        if (!$isPoc && $fecha === $today && $now->format('H:i') >= $horario->hora_fin) {
            return redirect()->route('reservaciones.eventos.create', ['evento_id' => $evento->id, 'fecha' => $fecha])
                ->withInput()
                ->with('error', 'El horario seleccionado ya finalizó para el día de hoy.');
        }

        // Verificar cupo disponible del horario en la fecha seleccionada
        $ocupados = Reservacion::where('evento_especial_id', $evento->id)
            ->where('evento_especial_horario_id', $horario->id)
            ->where('fecha', $fecha)
            ->where('estatus', 'activa')
            ->count();

        if ($ocupados >= $horario->cupo) {
            return redirect()->route('reservaciones.eventos.create', ['evento_id' => $evento->id, 'fecha' => $fecha])
                ->withInput()
                ->with('error', "El horario seleccionado ({$horario->rango_texto}) ya alcanzó su cupo máximo de {$horario->cupo} lugares.");
        }

        $empleado = Empleado::where('numero_empleado', $validated['numero_empleado'])->first();
        if (!$empleado || strtolower(trim((string) $empleado->correo)) !== $validated['correo']) {
            return redirect()->route('reservaciones.eventos.create', ['evento_id' => $evento->id, 'fecha' => $fecha])
                ->withInput()
                ->with('error', 'El número de empleado o correo electrónico no coinciden con nuestros registros.');
        }

        if (!$empleado->activo) {
            return redirect()->route('reservaciones.eventos.create', ['evento_id' => $evento->id, 'fecha' => $fecha])
                ->withInput()
                ->with('error', 'El colaborador se encuentra inactivo. Comuníquese con administración.');
        }

        $duplicada = Reservacion::where('empleado_id', $empleado->id)
            ->where('fecha', $fecha)
            ->where('estatus', 'activa')
            ->first();

        if ($duplicada) {
            return redirect()->route('reservaciones.eventos.create', ['evento_id' => $evento->id, 'fecha' => $fecha])
                ->withInput()
                ->with('error', "El colaborador {$empleado->nombre} ya cuenta con una reservación activa para el {$fecha}.");
        }

        $reservacion = Reservacion::create([
            'empleado_id' => $empleado->id,
            'fecha' => $fecha,
            'hora' => $horario->hora_inicio,
            'estatus' => 'activa',
            'evento_especial_id' => $evento->id,
            'evento_especial_horario_id' => $horario->id,
        ]);

        $formattedFecha = Carbon::parse($fecha, $timezone)->format('d/m/Y');

        Log::channel('eventos_especiales')->info('Reservación registrada en Evento Especial', [
            'reservacion_id' => $reservacion->id,
            'evento_id' => $evento->id,
            'evento_nombre' => $evento->nombre,
            'horario' => $horario->rango_texto,
            'fecha' => $fecha,
            'empleado_id' => $empleado->id,
            'numero_empleado' => $empleado->numero_empleado,
            'ip' => $request->ip(),
        ]);

        return redirect()->route('reservaciones.eventos.create', ['evento_id' => $evento->id, 'fecha' => $fecha])
            ->with('success_evento_reservation', [
                'empleado' => $empleado->nombre,
                'evento' => $evento->nombre,
                'horario' => $horario->etiqueta_completa,
                'fecha' => $formattedFecha,
            ])
            ->with('success', "¡Reservación confirmada en {$evento->nombre} ({$horario->rango_texto}) para el {$formattedFecha}!");
    }
}

