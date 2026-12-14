<?php

namespace App\Http\Controllers;

use App\Models\EventoEspecial;
use App\Models\EventoEspecialHorario;
use Carbon\Carbon;
use Carbon\CarbonPeriod;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class EventoEspecialController extends Controller
{
    /**
     * Muestra la vista administrable de Eventos Especiales bajo Configuración.
     */
    public function index(Request $request): View|JsonResponse
    {
        $timezone = config('app.timezone', 'America/Mexico_City');
        $mesParam = $request->query('mes');

        try {
            $mesActual = ($mesParam
                ? Carbon::createFromFormat('Y-m', $mesParam, $timezone)->startOfMonth()
                : Carbon::now($timezone)->startOfMonth()
            )->locale('es');
        } catch (\Exception $e) {
            $mesActual = Carbon::now($timezone)->startOfMonth()->locale('es');
        }

        $mesesEs = [
            1 => 'Enero', 2 => 'Febrero', 3 => 'Marzo', 4 => 'Abril',
            5 => 'Mayo', 6 => 'Junio', 7 => 'Julio', 8 => 'Agosto',
            9 => 'Septiembre', 10 => 'Octubre', 11 => 'Noviembre', 12 => 'Diciembre',
        ];
        $mesTitulo = ($mesesEs[(int) $mesActual->month] ?? $mesActual->translatedFormat('F')) . ' ' . $mesActual->year;

        $inicioMesStr = $mesActual->copy()->startOfMonth()->format('Y-m-d');
        $finMesStr = $mesActual->copy()->endOfMonth()->format('Y-m-d');

        // Eventos activos que tienen al menos una fecha dentro del mes consultado
        $eventosMes = EventoEspecial::with('horarios')
            ->activo()
            ->inDateRange($inicioMesStr, $finMesStr)
            ->orderBy('fecha_inicio')
            ->get()
            ->filter(function (EventoEspecial $ev) use ($inicioMesStr, $finMesStr) {
                foreach ($ev->fechas_lista as $f) {
                    if ($f >= $inicioMesStr && $f <= $finMesStr) {
                        return true;
                    }
                }

                return false;
            })
            ->values();

        $registros = EventoEspecial::with(['horarios', 'createdBy', 'updatedBy'])
            ->withCount(['reservaciones as reservaciones_activas_count' => function ($q) {
                $q->where('estatus', 'activa');
            }])
            ->orderBy('fecha_inicio', 'desc')
            ->orderBy('id', 'desc')
            ->paginate(15)
            ->withQueryString();

        Log::channel('eventos_especiales')->info('Consulta de módulo Eventos Especiales realizada', [
            'user_id' => Auth::id(),
            'user_name' => Auth::user()?->name,
            'mes' => $mesActual->format('Y-m'),
            'ip' => $request->ip(),
        ]);

        if ($request->wantsJson() && !$request->hasHeader('X-Inertia')) {
            return response()->json([
                'success' => true,
                'data' => $registros,
            ]);
        }

        return view('eventos-especiales.index', [
            'mesActual' => $mesActual,
            'mesTitulo' => $mesTitulo,
            'mesAnterior' => $mesActual->copy()->subMonth()->format('Y-m'),
            'mesSiguiente' => $mesActual->copy()->addMonth()->format('Y-m'),
            'eventosMes' => $eventosMes,
            'registros' => $registros,
        ]);
    }

    /**
     * Crea un nuevo Evento Especial (inicialmente deshabilitado para permitir activación controlada).
     */
    public function store(Request $request): JsonResponse
    {
        $payload = $this->validatePayload($request);
        $targetDates = $this->resolveTargetDates($payload);

        if (EventoEspecial::hasDateOverlap($targetDates)) {
            Log::channel('eventos_especiales')->warning('Intento de crear evento especial con traslape de fechas', [
                'user_id' => Auth::id(),
                'fechas' => $targetDates,
                'ip' => $request->ip(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Una o más fechas seleccionadas ya están asignadas a otro Evento Especial activo.',
            ], 422);
        }

        $evento = DB::transaction(function () use ($payload, $targetDates) {
            $ev = EventoEspecial::create([
                'nombre' => trim($payload['nombre']),
                'descripcion' => isset($payload['descripcion']) ? trim((string) $payload['descripcion']) : null,
                'fecha_inicio' => min($targetDates),
                'fecha_fin' => max($targetDates),
                'fechas_especificas' => $targetDates,
                'hora_apertura_reservas' => $payload['hora_apertura_reservas'],
                'hora_cierre_reservas' => $payload['hora_cierre_reservas'],
                'habilitado' => false,
                'estatus' => EventoEspecial::STATUS_ACTIVO,
                'created_by' => Auth::id(),
            ]);

            foreach (array_values($payload['horarios']) as $idx => $h) {
                $ev->horarios()->create([
                    'hora_inicio' => $h['hora_inicio'],
                    'hora_fin' => $h['hora_fin'],
                    'etiqueta' => !empty($h['etiqueta']) ? trim((string) $h['etiqueta']) : null,
                    'cupo' => (int) $h['cupo'],
                    'orden' => $idx + 1,
                ]);
            }

            return $ev->load(['horarios', 'createdBy']);
        });

        Log::channel('eventos_especiales')->info('Evento especial registrado exitosamente', [
            'id' => $evento->id,
            'nombre' => $evento->nombre,
            'fechas' => $targetDates,
            'horarios_count' => $evento->horarios->count(),
            'habilitado' => $evento->habilitado,
            'created_by' => Auth::id(),
            'ip' => $request->ip(),
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Evento especial registrado. Usa el botón "Habilitar" cuando desees abrir las reservaciones.',
            'data' => $this->formatRecord($evento),
        ], 201);
    }

    /**
     * Edita las fechas, ventana de reservas y horarios/cupos de un Evento Especial.
     */
    public function update(Request $request, EventoEspecial $eventoEspecial): JsonResponse
    {
        $payload = $this->validatePayload($request);
        $targetDates = $this->resolveTargetDates($payload);

        if ($eventoEspecial->isActivo() && EventoEspecial::hasDateOverlap($targetDates, $eventoEspecial->id)) {
            return response()->json([
                'success' => false,
                'message' => 'Las fechas seleccionadas se traslapan con otro Evento Especial activo.',
            ], 422);
        }

        $evento = DB::transaction(function () use ($eventoEspecial, $payload, $targetDates) {
            $eventoEspecial->update([
                'nombre' => trim($payload['nombre']),
                'descripcion' => isset($payload['descripcion']) ? trim((string) $payload['descripcion']) : null,
                'fecha_inicio' => min($targetDates),
                'fecha_fin' => max($targetDates),
                'fechas_especificas' => $targetDates,
                'hora_apertura_reservas' => $payload['hora_apertura_reservas'],
                'hora_cierre_reservas' => $payload['hora_cierre_reservas'],
                'updated_by' => Auth::id(),
            ]);

            $keptIds = [];
            foreach (array_values($payload['horarios']) as $idx => $h) {
                $horarioData = [
                    'hora_inicio' => $h['hora_inicio'],
                    'hora_fin' => $h['hora_fin'],
                    'etiqueta' => !empty($h['etiqueta']) ? trim((string) $h['etiqueta']) : null,
                    'cupo' => (int) $h['cupo'],
                    'orden' => $idx + 1,
                ];

                if (!empty($h['id'])) {
                    $existingHorario = $eventoEspecial->horarios()->where('id', (int) $h['id'])->first();
                    if ($existingHorario) {
                        $existingHorario->update($horarioData);
                        $keptIds[] = $existingHorario->id;
                        continue;
                    }
                }

                $created = $eventoEspecial->horarios()->create($horarioData);
                $keptIds[] = $created->id;
            }

            $eventoEspecial->horarios()->whereNotIn('id', $keptIds)->delete();

            return $eventoEspecial->load(['horarios', 'createdBy', 'updatedBy']);
        });

        Log::channel('eventos_especiales')->info('Evento especial actualizado exitosamente', [
            'id' => $evento->id,
            'nombre' => $evento->nombre,
            'fechas' => $targetDates,
            'horarios_count' => $evento->horarios->count(),
            'updated_by' => Auth::id(),
            'ip' => $request->ip(),
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Programación del evento especial actualizada correctamente.',
            'data' => $this->formatRecord($evento),
        ]);
    }

    /**
     * Habilita o deshabilita las reservaciones públicas para un Evento Especial cargado.
     */
    public function toggleHabilitado(Request $request, EventoEspecial $eventoEspecial): JsonResponse
    {
        if (!$eventoEspecial->isActivo()) {
            return response()->json([
                'success' => false,
                'message' => 'No se puede habilitar un evento que se encuentra cancelado. Reactívalo primero.',
            ], 422);
        }

        $nuevoValor = $request->has('habilitado')
            ? (bool) $request->boolean('habilitado')
            : !$eventoEspecial->habilitado;

        $eventoEspecial->update([
            'habilitado' => $nuevoValor,
            'updated_by' => Auth::id(),
        ]);

        Log::channel('eventos_especiales')->info('Cambio de habilitación de reservas en evento especial', [
            'id' => $eventoEspecial->id,
            'nombre' => $eventoEspecial->nombre,
            'habilitado' => $nuevoValor,
            'updated_by' => Auth::id(),
            'ip' => $request->ip(),
        ]);

        $estadoTexto = $nuevoValor ? 'habilitadas' : 'deshabilitadas';

        return response()->json([
            'success' => true,
            'message' => "Las reservaciones para \"{$eventoEspecial->nombre}\" fueron {$estadoTexto}.",
            'data' => $this->formatRecord($eventoEspecial->load('horarios')),
        ]);
    }

    /**
     * Cancela o reactiva la programación de un Evento Especial sin alterar el calendario ordinario.
     */
    public function updateStatus(Request $request, EventoEspecial $eventoEspecial): JsonResponse
    {
        $validated = $request->validate([
            'estatus' => [
                'required',
                'string',
                Rule::in([EventoEspecial::STATUS_ACTIVO, EventoEspecial::STATUS_CANCELADO]),
            ],
        ]);

        $newStatus = $validated['estatus'];
        $previousStatus = $eventoEspecial->estatus;

        if ($newStatus === EventoEspecial::STATUS_ACTIVO) {
            if (EventoEspecial::hasDateOverlap($eventoEspecial->fechas_lista, $eventoEspecial->id)) {
                return response()->json([
                    'success' => false,
                    'message' => 'No se puede reactivar porque sus fechas se traslapan con otro Evento Especial activo.',
                ], 422);
            }
        }

        $eventoEspecial->update([
            'estatus' => $newStatus,
            'habilitado' => $newStatus === EventoEspecial::STATUS_CANCELADO ? false : $eventoEspecial->habilitado,
            'updated_by' => Auth::id(),
        ]);

        Log::channel('eventos_especiales')->info('Estatus de evento especial modificado', [
            'id' => $eventoEspecial->id,
            'previous_status' => $previousStatus,
            'new_status' => $newStatus,
            'updated_by' => Auth::id(),
            'ip' => $request->ip(),
        ]);

        $accion = $newStatus === EventoEspecial::STATUS_ACTIVO ? 'reactivado' : 'cancelado';

        return response()->json([
            'success' => true,
            'message' => "El evento especial fue {$accion} correctamente.",
            'data' => $this->formatRecord($eventoEspecial->load('horarios')),
        ]);
    }

    /**
     * Valida los datos del Evento Especial y sus horarios/cupos.
     *
     * @return array<string, mixed>
     */
    private function validatePayload(Request $request): array
    {
        $validated = $request->validate([
            'nombre' => ['required', 'string', 'max:255'],
            'descripcion' => ['nullable', 'string', 'max:500'],
            'modalidad' => ['required', 'string', Rule::in(['individual', 'rango', 'seleccionadas'])],
            'fecha_inicio' => ['required_unless:modalidad,seleccionadas', 'nullable', 'date_format:Y-m-d'],
            'fecha_fin' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:fecha_inicio'],
            'fechas_especificas' => ['required_if:modalidad,seleccionadas', 'nullable', 'array', 'min:1'],
            'fechas_especificas.*' => ['required', 'date_format:Y-m-d'],
            'hora_apertura_reservas' => ['required', 'date_format:H:i'],
            'hora_cierre_reservas' => ['required', 'date_format:H:i', 'after:hora_apertura_reservas'],
            'horarios' => ['required', 'array', 'min:1', 'max:12'],
            'horarios.*.id' => ['nullable', 'integer'],
            'horarios.*.hora_inicio' => ['required', 'date_format:H:i'],
            'horarios.*.hora_fin' => ['required', 'date_format:H:i'],
            'horarios.*.etiqueta' => ['nullable', 'string', 'max:100'],
            'horarios.*.cupo' => ['required', 'integer', 'min:1', 'max:5000'],
        ], [
            'nombre.required' => 'El nombre del evento es obligatorio.',
            'fecha_inicio.required_unless' => 'La fecha de inicio es obligatoria.',
            'fecha_fin.after_or_equal' => 'La fecha de fin debe ser igual o posterior a la fecha de inicio.',
            'fechas_especificas.required_if' => 'Debes seleccionar al menos una fecha para el evento.',
            'hora_apertura_reservas.required' => 'La hora de apertura de reservas es obligatoria.',
            'hora_cierre_reservas.required' => 'La hora de cierre de reservas es obligatoria.',
            'hora_cierre_reservas.after' => 'La hora de cierre de reservas debe ser posterior a la hora de apertura.',
            'horarios.required' => 'Debes configurar al menos un horario con cupo para el evento.',
            'horarios.*.cupo.min' => 'El cupo de cada horario debe ser al menos 1 lugar.',
        ]);

        foreach ($validated['horarios'] as $i => $h) {
            if ($h['hora_fin'] <= $h['hora_inicio']) {
                throw ValidationException::withMessages([
                    "horarios.{$i}.hora_fin" => 'La hora de fin de cada horario debe ser posterior a su hora de inicio.',
                ]);
            }
        }

        return $validated;
    }

    /**
     * Resuelve el listado exacto y ordenado de fechas (Y-m-d) según la modalidad elegida.
     *
     * @param array<string, mixed> $payload
     * @return array<int, string>
     */
    private function resolveTargetDates(array $payload): array
    {
        $modalidad = $payload['modalidad'];

        if ($modalidad === 'seleccionadas') {
            $dates = array_values(array_unique($payload['fechas_especificas'] ?? []));
            sort($dates);

            return $dates;
        }

        $inicio = $payload['fecha_inicio'];
        $fin = $modalidad === 'rango' ? ($payload['fecha_fin'] ?? $inicio) : $inicio;

        $dates = [];
        foreach (CarbonPeriod::create($inicio, $fin) as $day) {
            $dates[] = $day->format('Y-m-d');
        }

        return $dates;
    }

    /**
     * @return array<string, mixed>
     */
    private function formatRecord(EventoEspecial $evento): array
    {
        return [
            'id' => $evento->id,
            'nombre' => $evento->nombre,
            'descripcion' => $evento->descripcion,
            'fecha_inicio' => $evento->fecha_inicio->format('Y-m-d'),
            'fecha_fin' => $evento->fecha_fin->format('Y-m-d'),
            'fechas_lista' => $evento->fechas_lista,
            'cantidad_dias' => $evento->cantidad_dias,
            'hora_apertura_reservas' => $evento->hora_apertura_reservas,
            'hora_cierre_reservas' => $evento->hora_cierre_reservas,
            'habilitado' => $evento->habilitado,
            'estatus' => $evento->estatus,
            'horarios' => $evento->horarios->map(fn (EventoEspecialHorario $h) => [
                'id' => $h->id,
                'hora_inicio' => $h->hora_inicio,
                'hora_fin' => $h->hora_fin,
                'etiqueta' => $h->etiqueta,
                'cupo' => $h->cupo,
            ])->values()->all(),
        ];
    }
}

