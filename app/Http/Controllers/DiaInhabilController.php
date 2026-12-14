<?php

namespace App\Http\Controllers;

use App\Models\DiaInhabil;
use Carbon\Carbon;
use Carbon\CarbonPeriod;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class DiaInhabilController extends Controller
{
    /**
     * Muestra el calendario administrable y la tabla de días inhábiles.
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

        $inicioCalendario = $mesActual->copy()->startOfWeek(Carbon::MONDAY);
        $finCalendario = $mesActual->copy()->endOfMonth()->endOfWeek(Carbon::SUNDAY);

        $registrosMes = DiaInhabil::activo()
            ->inDateRange($inicioCalendario->format('Y-m-d'), $finCalendario->format('Y-m-d'))
            ->orderBy('fecha_inicio')
            ->get();

        // Mapear registros activos por fecha (Y-m-d) para el renderizado rápido del calendario
        $mapaDias = [];
        foreach ($registrosMes as $reg) {
            foreach (CarbonPeriod::create($reg->fecha_inicio, $reg->fecha_fin) as $dia) {
                $key = $dia->format('Y-m-d');
                $mapaDias[$key] = $reg;
            }
        }

        $calendarDays = [];
        $todayStr = Carbon::today($timezone)->format('Y-m-d');
        foreach (CarbonPeriod::create($inicioCalendario, $finCalendario) as $dia) {
            $dateStr = $dia->format('Y-m-d');
            $calendarDays[] = [
                'date' => $dateStr,
                'day' => $dia->day,
                'inMonth' => $dia->month === $mesActual->month,
                'isToday' => $dateStr === $todayStr,
                'isWeekend' => $dia->isWeekend(),
                'registro' => $mapaDias[$dateStr] ?? null,
            ];
        }

        $registros = DiaInhabil::with(['createdBy', 'updatedBy'])
            ->orderBy('fecha_inicio', 'desc')
            ->orderBy('id', 'desc')
            ->paginate(15)
            ->withQueryString();

        Log::channel('dias_inhabiles')->info('Consulta de calendario de días inhábiles realizada', [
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

        return view('dias-inhabiles.index', [
            'mesActual' => $mesActual,
            'mesTitulo' => $mesTitulo,
            'mesAnterior' => $mesActual->copy()->subMonth()->format('Y-m'),
            'mesSiguiente' => $mesActual->copy()->addMonth()->format('Y-m'),
            'calendarDays' => $calendarDays,
            'registros' => $registros,
            'tipos' => DiaInhabil::TIPOS,
        ]);
    }

    /**
     * Registra un día inhábil individual o un periodo consecutivo.
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $this->validatePayload($request);
        $fechaInicio = $validated['fecha_inicio'];
        $fechaFin = $validated['fecha_fin'] ?? $fechaInicio;

        if (DiaInhabil::hasOverlap($fechaInicio, $fechaFin)) {
            Log::channel('dias_inhabiles')->warning('Intento de registrar fecha inhábil traslapada', [
                'user_id' => Auth::id(),
                'fecha_inicio' => $fechaInicio,
                'fecha_fin' => $fechaFin,
                'ip' => $request->ip(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Ya existe un registro activo que se traslapa con el rango de fechas seleccionado.',
            ], 422);
        }

        $diaInhabil = DiaInhabil::create([
            'fecha_inicio' => $fechaInicio,
            'fecha_fin' => $fechaFin,
            'tipo' => $validated['tipo'],
            'motivo' => trim($validated['motivo']),
            'estatus' => DiaInhabil::STATUS_ACTIVO,
            'created_by' => Auth::id(),
        ]);

        $diaInhabil->load('createdBy');

        Log::channel('dias_inhabiles')->info('Día/periodo inhábil registrado exitosamente', [
            'id' => $diaInhabil->id,
            'fecha_inicio' => $fechaInicio,
            'fecha_fin' => $fechaFin,
            'tipo' => $diaInhabil->tipo,
            'motivo' => $diaInhabil->motivo,
            'created_by' => Auth::id(),
            'ip' => $request->ip(),
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Fecha inhábil registrada correctamente.',
            'data' => $this->formatRecord($diaInhabil),
        ], 201);
    }

    /**
     * Edita una fecha inhábil o periodo consecutivo existente.
     */
    public function update(Request $request, DiaInhabil $diaInhabil): JsonResponse
    {
        $validated = $this->validatePayload($request);
        $fechaInicio = $validated['fecha_inicio'];
        $fechaFin = $validated['fecha_fin'] ?? $fechaInicio;

        if ($diaInhabil->isActivo() && DiaInhabil::hasOverlap($fechaInicio, $fechaFin, $diaInhabil->id)) {
            Log::channel('dias_inhabiles')->warning('Intento de actualizar fecha inhábil con traslape', [
                'id' => $diaInhabil->id,
                'user_id' => Auth::id(),
                'fecha_inicio' => $fechaInicio,
                'fecha_fin' => $fechaFin,
                'ip' => $request->ip(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'El rango actualizado se traslapa con otro registro activo.',
            ], 422);
        }

        $diaInhabil->update([
            'fecha_inicio' => $fechaInicio,
            'fecha_fin' => $fechaFin,
            'tipo' => $validated['tipo'],
            'motivo' => trim($validated['motivo']),
            'updated_by' => Auth::id(),
        ]);

        $diaInhabil->load(['createdBy', 'updatedBy']);

        Log::channel('dias_inhabiles')->info('Día/periodo inhábil actualizado exitosamente', [
            'id' => $diaInhabil->id,
            'fecha_inicio' => $fechaInicio,
            'fecha_fin' => $fechaFin,
            'tipo' => $diaInhabil->tipo,
            'motivo' => $diaInhabil->motivo,
            'updated_by' => Auth::id(),
            'ip' => $request->ip(),
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Registro actualizado correctamente.',
            'data' => $this->formatRecord($diaInhabil),
        ]);
    }

    /**
     * Cancela o reactiva una fecha inhábil o periodo consecutivo.
     */
    public function updateStatus(Request $request, DiaInhabil $diaInhabil): JsonResponse
    {
        $validated = $request->validate([
            'estatus' => [
                'required',
                'string',
                Rule::in([DiaInhabil::STATUS_ACTIVO, DiaInhabil::STATUS_CANCELADO]),
            ],
        ], [
            'estatus.required' => 'El estatus es obligatorio.',
            'estatus.in' => 'El estatus solo puede ser activo o cancelado.',
        ]);

        $newStatus = $validated['estatus'];
        $previousStatus = $diaInhabil->estatus;

        if ($newStatus === DiaInhabil::STATUS_ACTIVO) {
            $start = $diaInhabil->fecha_inicio->format('Y-m-d');
            $end = $diaInhabil->fecha_fin->format('Y-m-d');

            if (DiaInhabil::hasOverlap($start, $end, $diaInhabil->id)) {
                return response()->json([
                    'success' => false,
                    'message' => 'No se puede reactivar porque existe otro registro activo en el mismo rango de fechas.',
                ], 422);
            }
        }

        $diaInhabil->update([
            'estatus' => $newStatus,
            'updated_by' => Auth::id(),
        ]);

        Log::channel('dias_inhabiles')->info('Estatus de día inhábil modificado', [
            'id' => $diaInhabil->id,
            'previous_status' => $previousStatus,
            'new_status' => $newStatus,
            'updated_by' => Auth::id(),
            'ip' => $request->ip(),
        ]);

        $accion = $newStatus === DiaInhabil::STATUS_ACTIVO ? 'reactivado' : 'cancelado';

        return response()->json([
            'success' => true,
            'message' => "El registro fue {$accion} correctamente.",
            'data' => $this->formatRecord($diaInhabil),
        ]);
    }

    /**
     * Valida la carga útil para crear o actualizar registros de días inhábiles.
     *
     * @return array{fecha_inicio: string, fecha_fin: ?string, tipo: string, motivo: string}
     */
    private function validatePayload(Request $request): array
    {
        return $request->validate([
            'fecha_inicio' => ['required', 'date_format:Y-m-d'],
            'fecha_fin' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:fecha_inicio'],
            'tipo' => ['required', 'string', Rule::in(array_keys(DiaInhabil::TIPOS))],
            'motivo' => ['required', 'string', 'max:255'],
        ], [
            'fecha_inicio.required' => 'La fecha de inicio es obligatoria.',
            'fecha_inicio.date_format' => 'La fecha de inicio debe tener formato AAAA-MM-DD.',
            'fecha_fin.date_format' => 'La fecha de fin debe tener formato AAAA-MM-DD.',
            'fecha_fin.after_or_equal' => 'La fecha de fin debe ser igual o posterior a la fecha de inicio.',
            'tipo.required' => 'El tipo de suspensión es obligatorio.',
            'tipo.in' => 'El tipo seleccionado no es válido.',
            'motivo.required' => 'El motivo o descripción es obligatorio.',
            'motivo.max' => 'El motivo no debe exceder los 255 caracteres.',
        ]);
    }

    /**
     * Estructura estándar de respuesta JSON para un registro de Día Inhábil.
     *
     * @return array<string, mixed>
     */
    private function formatRecord(DiaInhabil $diaInhabil): array
    {
        return [
            'id' => $diaInhabil->id,
            'fecha_inicio' => $diaInhabil->fecha_inicio->format('Y-m-d'),
            'fecha_fin' => $diaInhabil->fecha_fin->format('Y-m-d'),
            'tipo' => $diaInhabil->tipo,
            'tipo_label' => $diaInhabil->tipo_label,
            'motivo' => $diaInhabil->motivo,
            'estatus' => $diaInhabil->estatus,
            'cantidad_dias' => $diaInhabil->cantidad_dias,
            'created_by' => $diaInhabil->createdBy?->name ?? 'Usuario',
        ];
    }
}

