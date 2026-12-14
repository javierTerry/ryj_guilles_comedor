<?php

namespace App\Http\Controllers;

use App\Models\DiaInhabil;
use App\Models\Empleado;
use App\Models\RegistroComedor;
use App\Models\Encuesta;
use App\Models\Reservacion;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReporteController extends Controller
{
    /**
     * Muestra la vista del menú de reportes consultando todos los empleados
     * con su conteo total de visitas en orden descendente acotado por un rango de fecha (si aplica),
     * con rango de registros por página (25, 50, 75, 100).
     */
    public function index(Request $request)
    {
        // Obtener lista de departamentos únicos para el selector
        $departamentos = Empleado::select('departamento')
            ->whereNotNull('departamento')
            ->where('departamento', '!=', '')
            ->distinct()
            ->orderBy('departamento')
            ->pluck('departamento');

        $fechaInicio = $request->input('fecha_inicio');
        $fechaFin = $request->input('fecha_fin');
        $disabledDates = DiaInhabil::getDisabledDatesForReports();

        // Consulta base de TODOS los empleados con el conteo de sus visitas al comedor acotado por rango de fecha (excluyendo días inhábiles)
        $query = Empleado::withCount(['registrosComedor' => function ($q) use ($fechaInicio, $fechaFin, $disabledDates) {
            if ($fechaInicio) {
                $q->where('fecha', '>=', $fechaInicio);
            }
            if ($fechaFin) {
                $q->where('fecha', '<=', $fechaFin);
            }
            if (!empty($disabledDates)) {
                $q->whereNotIn('fecha', $disabledDates);
            }
        }]);

        // Filtro por Búsqueda (Nombre o Número de Empleado)
        if ($request->filled('search')) {
            $search = $request->input('search');
            $query->where(function ($q) use ($search) {
                $q->where('nombre', 'like', "%{$search}%")
                  ->orWhere('numero_empleado', 'like', "%{$search}%")
                  ->orWhere('correo', 'like', "%{$search}%");
            });
        }

        // Filtro por Departamento
        if ($request->filled('departamento')) {
            $query->where('departamento', $request->input('departamento'));
        }

        // Filtro por Estatus (Activo / Inactivo)
        if ($request->filled('estatus')) {
            $estatus = $request->input('estatus') === '1';
            $query->where('activo', $estatus);
        }

        // Rango de registros por página (Default: 25. Opciones: 25, 50, 75, 100)
        $perPage = (int) $request->input('per_page', 25);
        if (!in_array($perPage, [25, 50, 75, 100])) {
            $perPage = 25;
        }

        // Total de empleados filtrados
        $totalEmpleadosFiltrados = (clone $query)->count();

        // Suma total de visitas contabilizadas en el rango para los empleados consultados
        $totalVisitas = (clone $query)->get()->sum('registros_comedor_count');

        // Paginación dinámica ordenados por visitas descendente
        $empleados = $query->orderBy('registros_comedor_count', 'desc')
                           ->orderBy('nombre', 'asc')
                           ->paginate($perPage)
                           ->withQueryString();

        $hasFilters = $request->anyFilled(['search', 'departamento', 'estatus', 'fecha_inicio', 'fecha_fin']) || $request->filled('per_page');

        // Trazabilidad en canal dedicado 'reportes'
        Log::channel('reportes')->info('Consulta de reporte de empleados realizada', [
            'usuario_id' => auth()->id(),
            'usuario_nombre' => auth()->user()->name ?? 'Desconocido',
            'ip' => $request->ip(),
            'per_page' => $perPage,
            'filtros' => array_filter($request->only(['search', 'departamento', 'estatus', 'fecha_inicio', 'fecha_fin', 'per_page'])),
            'total_empleados' => $totalEmpleadosFiltrados,
            'total_visitas' => $totalVisitas,
        ]);

        return view('reportes.index', compact(
            'empleados',
            'departamentos',
            'totalEmpleadosFiltrados',
            'totalVisitas',
            'hasFilters',
            'perPage',
            'fechaInicio',
            'fechaFin'
        ));
    }

    /**
     * Genera y descarga el archivo CSV con todos los empleados y sus métricas de visitas acotadas por fecha.
     */
    public function exportCsv(Request $request)
    {
        $fechaInicio = $request->input('fecha_inicio');
        $fechaFin = $request->input('fecha_fin');
        $disabledDates = DiaInhabil::getDisabledDatesForReports();

        $query = Empleado::withCount(['registrosComedor' => function ($q) use ($fechaInicio, $fechaFin, $disabledDates) {
            if ($fechaInicio) {
                $q->where('fecha', '>=', $fechaInicio);
            }
            if ($fechaFin) {
                $q->where('fecha', '<=', $fechaFin);
            }
            if (!empty($disabledDates)) {
                $q->whereNotIn('fecha', $disabledDates);
            }
        }]);

        if ($request->filled('search')) {
            $search = $request->input('search');
            $query->where(function ($q) use ($search) {
                $q->where('nombre', 'like', "%{$search}%")
                  ->orWhere('numero_empleado', 'like', "%{$search}%")
                  ->orWhere('correo', 'like', "%{$search}%");
            });
        }

        if ($request->filled('departamento')) {
            $query->where('departamento', $request->input('departamento'));
        }

        if ($request->filled('estatus')) {
            $estatus = $request->input('estatus') === '1';
            $query->where('activo', $estatus);
        }

        $totalAExportar = (clone $query)->count();
        $totalVisitasExportadas = (clone $query)->get()->sum('registros_comedor_count');

        // Trazabilidad en canal dedicado 'reportes'
        Log::channel('reportes')->info('Exportación de archivo CSV de empleados generada', [
            'usuario_id' => auth()->id(),
            'usuario_nombre' => auth()->user()->name ?? 'Desconocido',
            'ip' => $request->ip(),
            'filtros' => array_filter($request->only(['search', 'departamento', 'estatus', 'fecha_inicio', 'fecha_fin'])),
            'total_registros_exportados' => $totalAExportar,
            'total_visitas_exportadas' => $totalVisitasExportadas,
        ]);

        $filename = 'reporte_empleados_visitas_' . date('Ymd_His') . '.csv';

        $headers = [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
            'Pragma' => 'no-cache',
            'Cache-Control' => 'must-revalidate, post-check=0, pre-check=0',
            'Expires' => '0',
        ];

        $callback = function () use ($query) {
            $handle = fopen('php://output', 'w');

            // BOM para compatibilidad con Microsoft Excel UTF-8
            fprintf($handle, chr(0xEF) . chr(0xBB) . chr(0xBF));

            fputcsv($handle, [
                'ID Empleado',
                'Nº Empleado',
                'Nombre del Colaborador',
                'Correo Electrónico',
                'Departamento',
                'Puesto',
                'Estatus Empleado',
                'Total Visitas Comedor'
            ]);

            $query->orderBy('registros_comedor_count', 'desc')
                  ->orderBy('nombre', 'asc')
                  ->chunk(500, function ($empleados) use ($handle) {
                      foreach ($empleados as $emp) {
                          fputcsv($handle, [
                              $emp->id,
                              $emp->numero_empleado ?? '',
                              $emp->nombre ?? '',
                              $emp->correo ?? '',
                              $emp->departamento ?? 'Sin departamento',
                              $emp->puesto ?? 'Sin puesto',
                              $emp->activo ? 'Activo' : 'Inactivo',
                              $emp->registros_comedor_count ?? 0,
                          ]);
                      }
                  });

            fclose($handle);
        };

        return new StreamedResponse($callback, 200, $headers);
    }

    /**
     * Muestra la vista del reporte detallado de visitas con horario de ingreso al comedor.
     * Si no se aplican filtros de fecha, toma por defecto la semana actual.
     */
    public function visitas(Request $request)
    {
        $departamentos = Empleado::select('departamento')
            ->whereNotNull('departamento')
            ->where('departamento', '!=', '')
            ->distinct()
            ->orderBy('departamento')
            ->pluck('departamento');

        // Si no se proporcionaron fechas explícitas, usar por defecto el rango de la semana actual
        $hasCustomDateFilter = $request->filled('fecha_inicio') || $request->filled('fecha_fin');

        $fechaInicio = $request->input('fecha_inicio', Carbon::now()->startOfWeek()->format('Y-m-d'));
        $fechaFin = $request->input('fecha_fin', Carbon::now()->endOfWeek()->format('Y-m-d'));
        $disabledDates = DiaInhabil::getDisabledDatesForReports();

        // Consulta base sobre RegistroComedor con relación a Empleado (excluyendo días inhábiles)
        $query = RegistroComedor::with('empleado')
            ->whereHas('empleado')
            ->when(!empty($disabledDates), fn ($q) => $q->whereNotIn('fecha', $disabledDates));

        if ($fechaInicio) {
            $query->whereDate('fecha', '>=', $fechaInicio);
        }
        if ($fechaFin) {
            $query->whereDate('fecha', '<=', $fechaFin);
        }

        // Filtro por Búsqueda (Nombre o Número de Empleado)
        if ($request->filled('search')) {
            $search = $request->input('search');
            $query->whereHas('empleado', function ($q) use ($search) {
                $q->where('nombre', 'like', "%{$search}%")
                  ->orWhere('numero_empleado', 'like', "%{$search}%")
                  ->orWhere('correo', 'like', "%{$search}%");
            });
        }

        // Filtro por Departamento
        if ($request->filled('departamento')) {
            $dept = $request->input('departamento');
            $query->whereHas('empleado', function ($q) use ($dept) {
                $q->where('departamento', $dept);
            });
        }

        // Filtro por Estatus (Activo / Inactivo)
        if ($request->filled('estatus')) {
            $estatus = $request->input('estatus') === '1';
            $query->whereHas('empleado', function ($q) use ($estatus) {
                $q->where('activo', $estatus);
            });
        }

        // Rango de registros por página (Default: 25. Opciones: 25, 50, 75, 100)
        $perPage = (int) $request->input('per_page', 25);
        if (!in_array($perPage, [25, 50, 75, 100])) {
            $perPage = 25;
        }

        // Total de visitas filtradas
        $totalVisitas = (clone $query)->count();

        // Paginación dinámica ordenada por fecha y hora de ingreso descendente
        $visitas = $query->orderBy('fecha_hora', 'desc')
                         ->paginate($perPage)
                         ->withQueryString();

        $hasFilters = $request->anyFilled(['search', 'departamento', 'estatus', 'fecha_inicio', 'fecha_fin']) || $request->filled('per_page');

        // Trazabilidad en canal dedicado 'visitas'
        Log::channel('visitas')->info('Consulta de reporte de visitas al comedor realizada', [
            'usuario_id' => auth()->id(),
            'usuario_nombre' => auth()->user()->name ?? 'Desconocido',
            'ip' => $request->ip(),
            'per_page' => $perPage,
            'fecha_inicio_usada' => $fechaInicio,
            'fecha_fin_usada' => $fechaFin,
            'es_semana_actual_default' => !$hasCustomDateFilter,
            'filtros' => array_filter($request->only(['search', 'departamento', 'estatus', 'fecha_inicio', 'fecha_fin', 'per_page'])),
            'total_visitas' => $totalVisitas,
        ]);

        return view('reportes.visitas', compact(
            'visitas',
            'departamentos',
            'totalVisitas',
            'hasFilters',
            'hasCustomDateFilter',
            'perPage',
            'fechaInicio',
            'fechaFin'
        ));
    }

    /**
     * Genera y descarga el archivo CSV con las visitas detalladas con horario de ingreso.
     */
    public function exportVisitasCsv(Request $request)
    {
        $fechaInicio = $request->input('fecha_inicio', Carbon::now()->startOfWeek()->format('Y-m-d'));
        $fechaFin = $request->input('fecha_fin', Carbon::now()->endOfWeek()->format('Y-m-d'));

        $disabledDates = DiaInhabil::getDisabledDatesForReports();
        $query = RegistroComedor::with('empleado')
            ->whereHas('empleado')
            ->when(!empty($disabledDates), fn ($q) => $q->whereNotIn('fecha', $disabledDates));

        if ($fechaInicio) {
            $query->whereDate('fecha', '>=', $fechaInicio);
        }
        if ($fechaFin) {
            $query->whereDate('fecha', '<=', $fechaFin);
        }

        if ($request->filled('search')) {
            $search = $request->input('search');
            $query->whereHas('empleado', function ($q) use ($search) {
                $q->where('nombre', 'like', "%{$search}%")
                  ->orWhere('numero_empleado', 'like', "%{$search}%")
                  ->orWhere('correo', 'like', "%{$search}%");
            });
        }

        if ($request->filled('departamento')) {
            $dept = $request->input('departamento');
            $query->whereHas('empleado', function ($q) use ($dept) {
                $q->where('departamento', $dept);
            });
        }

        if ($request->filled('estatus')) {
            $estatus = $request->input('estatus') === '1';
            $query->whereHas('empleado', function ($q) use ($estatus) {
                $q->where('activo', $estatus);
            });
        }

        $totalVisitasExportadas = (clone $query)->count();

        // Trazabilidad en canal dedicado 'visitas'
        Log::channel('visitas')->info('Exportación de archivo CSV de reporte de visitas generada', [
            'usuario_id' => auth()->id(),
            'usuario_nombre' => auth()->user()->name ?? 'Desconocido',
            'ip' => $request->ip(),
            'fecha_inicio' => $fechaInicio,
            'fecha_fin' => $fechaFin,
            'filtros' => array_filter($request->only(['search', 'departamento', 'estatus', 'fecha_inicio', 'fecha_fin'])),
            'total_registros_exportados' => $totalVisitasExportadas,
        ]);

        $filename = 'reporte_visitas_comedor_' . date('Ymd_His') . '.csv';

        $headers = [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
            'Pragma' => 'no-cache',
            'Cache-Control' => 'must-revalidate, post-check=0, pre-check=0',
            'Expires' => '0',
        ];

        $callback = function () use ($query) {
            $handle = fopen('php://output', 'w');

            // BOM para compatibilidad con Microsoft Excel UTF-8
            fprintf($handle, chr(0xEF) . chr(0xBB) . chr(0xBF));

            fputcsv($handle, [
                'Nº Empleado',
                'Nombre del Colaborador',
                'Correo Electrónico',
                'Departamento',
                'Puesto',
                'Estatus Empleado',
                'Fecha de Visita',
                'Horario de Ingreso'
            ]);

            $query->orderBy('fecha_hora', 'desc')
                  ->chunk(500, function ($visitas) use ($handle) {
                      foreach ($visitas as $visita) {
                          $emp = $visita->empleado;
                          $fechaHora = $visita->fecha_hora ? Carbon::parse($visita->fecha_hora) : null;
                          fputcsv($handle, [
                              $emp->numero_empleado ?? '',
                              $emp->nombre ?? '',
                              $emp->correo ?? '',
                              $emp->departamento ?? 'Sin departamento',
                              $emp->puesto ?? 'Sin puesto',
                              $emp->activo ? 'Activo' : 'Inactivo',
                              $fechaHora ? $fechaHora->format('d/m/Y') : ($visita->fecha ? $visita->fecha->format('d/m/Y') : ''),
                              $fechaHora ? $fechaHora->format('H:i:s') : '',
                          ]);
                      }
                  });

            fclose($handle);
        };

        return new StreamedResponse($callback, 200, $headers);
    }

    /**
     * Muestra la vista del reporte detallado de encuestas de satisfacción del comedor.
     * Si no se aplican filtros de fecha, toma por defecto la semana actual.
     */
    public function encuestas(Request $request)
    {
        $departamentos = Empleado::select('departamento')
            ->whereNotNull('departamento')
            ->where('departamento', '!=', '')
            ->distinct()
            ->orderBy('departamento')
            ->pluck('departamento');

        // Si no se proporcionaron fechas explícitas, usar por defecto el rango de la semana actual
        $hasCustomDateFilter = $request->filled('fecha_inicio') || $request->filled('fecha_fin');

        $fechaInicio = $request->input('fecha_inicio', Carbon::now()->startOfWeek()->format('Y-m-d'));
        $fechaFin = $request->input('fecha_fin', Carbon::now()->endOfWeek()->format('Y-m-d'));

        // Consulta base sobre Encuesta con relación a Empleado (excluyendo días inhábiles)
        $disabledDates = DiaInhabil::getDisabledDatesForReports();
        $query = Encuesta::with('empleado')
            ->whereHas('empleado')
            ->when(!empty($disabledDates), fn ($q) => $q->whereNotIn('fecha', $disabledDates));

        if ($fechaInicio) {
            $query->whereDate('fecha', '>=', $fechaInicio);
        }
        if ($fechaFin) {
            $query->whereDate('fecha', '<=', $fechaFin);
        }

        // Filtro por Búsqueda (Nombre o Número de Empleado)
        if ($request->filled('search')) {
            $search = $request->input('search');
            $query->whereHas('empleado', function ($q) use ($search) {
                $q->where('nombre', 'like', "%{$search}%")
                  ->orWhere('numero_empleado', 'like', "%{$search}%")
                  ->orWhere('correo', 'like', "%{$search}%");
            });
        }

        // Filtro por Departamento
        if ($request->filled('departamento')) {
            $dept = $request->input('departamento');
            $query->whereHas('empleado', function ($q) use ($dept) {
                $q->where('departamento', $dept);
            });
        }

        // Filtro por Estatus (Activo / Inactivo)
        if ($request->filled('estatus')) {
            $estatus = $request->input('estatus') === '1';
            $query->whereHas('empleado', function ($q) use ($estatus) {
                $q->where('activo', $estatus);
            });
        }

        // Rango de registros por página (Default: 25. Opciones: 25, 50, 75, 100)
        $perPage = (int) $request->input('per_page', 25);
        if (!in_array($perPage, [25, 50, 75, 100])) {
            $perPage = 25;
        }

        // Métricas KPI para el encabezado del reporte
        $totalEncuestas = (clone $query)->count();
        $promedioCalificacion = $totalEncuestas > 0 ? round((clone $query)->avg('calificacion'), 2) : 0;
        $promedioConversion = $totalEncuestas > 0 ? round((clone $query)->avg('conversion'), 2) : 0;
        $promedioPonderado = $totalEncuestas > 0 ? round((clone $query)->avg('ponderacion_total'), 2) : 0;

        // Paginación ordenada por fecha y hora descendente
        $encuestas = $query->orderBy('fecha', 'desc')
                           ->orderBy('hora', 'desc')
                           ->paginate($perPage)
                           ->withQueryString();

        $hasFilters = $request->anyFilled(['search', 'departamento', 'estatus', 'fecha_inicio', 'fecha_fin']) || $request->filled('per_page');

        // Trazabilidad en canal dedicado 'encuestas'
        Log::channel('encuestas')->info('Consulta de reporte de encuestas realizada', [
            'usuario_id' => auth()->id(),
            'usuario_nombre' => auth()->user()->name ?? 'Desconocido',
            'ip' => $request->ip(),
            'per_page' => $perPage,
            'filtros' => array_filter($request->only(['search', 'departamento', 'estatus', 'fecha_inicio', 'fecha_fin', 'per_page'])),
            'total_encuestas' => $totalEncuestas,
            'promedio_calificacion' => $promedioCalificacion,
            'promedio_conversion' => $promedioConversion
        ]);

        return view('reportes.encuestas', compact(
            'encuestas',
            'departamentos',
            'totalEncuestas',
            'promedioCalificacion',
            'promedioConversion',
            'promedioPonderado',
            'hasCustomDateFilter',
            'hasFilters',
            'perPage',
            'fechaInicio',
            'fechaFin'
        ));
    }

    /**
     * Genera y descarga el archivo CSV con las encuestas de satisfacción filtradas.
     */
    public function exportEncuestasCsv(Request $request)
    {
        $fechaInicio = $request->input('fecha_inicio', Carbon::now()->startOfWeek()->format('Y-m-d'));
        $fechaFin = $request->input('fecha_fin', Carbon::now()->endOfWeek()->format('Y-m-d'));

        $disabledDates = DiaInhabil::getDisabledDatesForReports();
        $query = Encuesta::with('empleado')
            ->whereHas('empleado')
            ->when(!empty($disabledDates), fn ($q) => $q->whereNotIn('fecha', $disabledDates));

        if ($fechaInicio) {
            $query->whereDate('fecha', '>=', $fechaInicio);
        }
        if ($fechaFin) {
            $query->whereDate('fecha', '<=', $fechaFin);
        }

        if ($request->filled('search')) {
            $search = $request->input('search');
            $query->whereHas('empleado', function ($q) use ($search) {
                $q->where('nombre', 'like', "%{$search}%")
                  ->orWhere('numero_empleado', 'like', "%{$search}%")
                  ->orWhere('correo', 'like', "%{$search}%");
            });
        }

        if ($request->filled('departamento')) {
            $dept = $request->input('departamento');
            $query->whereHas('empleado', function ($q) use ($dept) {
                $q->where('departamento', $dept);
            });
        }

        if ($request->filled('estatus')) {
            $estatus = $request->input('estatus') === '1';
            $query->whereHas('empleado', function ($q) use ($estatus) {
                $q->where('activo', $estatus);
            });
        }

        $totalExportar = (clone $query)->count();

        Log::channel('encuestas')->info('Exportación CSV de encuestas generada', [
            'usuario_id' => auth()->id(),
            'usuario_nombre' => auth()->user()->name ?? 'Desconocido',
            'ip' => $request->ip(),
            'filtros' => array_filter($request->only(['search', 'departamento', 'estatus', 'fecha_inicio', 'fecha_fin'])),
            'total_registros_exportados' => $totalExportar,
        ]);

        $filename = 'reporte_encuestas_satisfaccion_' . date('Ymd_His') . '.csv';

        $headers = [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
            'Pragma' => 'no-cache',
            'Cache-Control' => 'must-revalidate, post-check=0, pre-check=0',
            'Expires' => '0',
        ];

        $callback = function () use ($query) {
            $handle = fopen('php://output', 'w');

            // BOM para UTF-8 Excel
            fprintf($handle, chr(0xEF) . chr(0xBB) . chr(0xBF));

            fputcsv($handle, [
                'ID Encuesta',
                'Nº Empleado',
                'Nombre del Colaborador',
                'Departamento',
                'Puesto',
                'Estatus Empleado',
                'Fecha Encuesta',
                'Hora Encuesta',
                'Calidad Alimentos (1-5)',
                'Calidad %',
                'Limpieza e Higiene (1-5)',
                'Limpieza %',
                'Temperatura Adecuada (1-5)',
                'Temperatura %',
                'Atención y Eficiencia (1-5)',
                'Atención %',
                'Presentación (1-5)',
                'Presentación %',
                'Calificación Promedio (1-5)',
                'Conversión (%)',
                'Ponderado Total (%)',
                'Comentarios'
            ]);

            $query->orderBy('fecha', 'desc')
                  ->orderBy('hora', 'desc')
                  ->chunk(500, function ($encuestas) use ($handle) {
                      foreach ($encuestas as $enc) {
                          $emp = $enc->empleado;
                          fputcsv($handle, [
                              $enc->id,
                              $emp->numero_empleado ?? '',
                              $emp->nombre ?? '',
                              $emp->departamento ?? 'Sin departamento',
                              $emp->puesto ?? 'Sin puesto',
                              $emp->activo ? 'Activo' : 'Inactivo',
                              $enc->fecha ? $enc->fecha->format('d/m/Y') : '',
                              $enc->hora ?? '',
                              $enc->calidad_alimentos,
                              $enc->calidad_alimentos_conversion . '%',
                              $enc->limpieza_higiene,
                              $enc->limpieza_higiene_conversion . '%',
                              $enc->temperatura_adecuada,
                              $enc->temperatura_adecuada_conversion . '%',
                              $enc->atencion_eficiencia,
                              $enc->atencion_eficiencia_conversion . '%',
                              $enc->presentacion,
                              $enc->presentacion_conversion . '%',
                              $enc->calificacion,
                              $enc->conversion . '%',
                              $enc->ponderacion_total . '%',
                              $enc->comentarios ?? '',
                          ]);
                      }
                  });

            fclose($handle);
        };

        return new StreamedResponse($callback, 200, $headers);
    }

    /**
     * Muestra la vista del Informe de Satisfacción del Usuario (ISU) en formato de reporte PDF imprimible.
     * Permite filtrar por:
     * - semana: Semana actual (calculada dinámicamente sin importar qué día se pida)
     * - quincena: 1 al 15 del mes actual
     * - mensual: 1er día al último día del mes actual
     */
    public function isu(Request $request)
    {
        $periodo = $request->input('periodo', 'mensual');
        $now = Carbon::now();

        switch ($periodo) {
            case 'semana':
                $fechaInicio = $now->copy()->startOfWeek();
                $fechaFin = $now->copy()->endOfWeek();
                $periodoTitulo = 'Semana Actual (' . $fechaInicio->format('d/m/Y') . ' - ' . $fechaFin->format('d/m/Y') . ')';
                break;
            case 'quincena':
                $fechaInicio = $now->copy()->startOfMonth();
                $fechaFin = $now->copy()->startOfMonth()->addDays(14); // 1 al 15 del mes actual
                $periodoTitulo = 'Quincena del Mes (' . $fechaInicio->format('d/m/Y') . ' - ' . $fechaFin->format('d/m/Y') . ')';
                break;
            case 'mensual':
            default:
                $periodo = 'mensual';
                $fechaInicio = $now->copy()->startOfMonth();
                $fechaFin = $now->copy()->endOfMonth();
                $periodoTitulo = 'Mes de ' . mb_strtoupper($fechaInicio->translatedFormat('F Y'));
                break;
        }

        // Consulta de encuestas dentro del período seleccionado (excluyendo días inhábiles)
        $disabledDates = DiaInhabil::getDisabledDatesForReports();
        $query = Encuesta::whereBetween('fecha', [$fechaInicio->format('Y-m-d'), $fechaFin->format('Y-m-d')])
            ->when(!empty($disabledDates), fn ($q) => $q->whereNotIn('fecha', $disabledDates));
        $totalEncuestas = (clone $query)->count();

        // Sección 2: Detalle por Criterios (Promedios de conversión en porcentaje)
        if ($totalEncuestas > 0) {
            $resultadoActual = $this->calcularPromediosIsu($query);
            $promediosCriterios = $resultadoActual['criterios'];
            $indiceGlobal = $resultadoActual['indice'];
        } else {
            // Si no hay encuestas en el rango filtrado, obtener promedio histórico o valores base de referencia para renderizado
            $historicoCount = Encuesta::count();
            if ($historicoCount > 0) {
                $resultadoHistorico = $this->calcularPromediosIsu(Encuesta::query());
                $promediosCriterios = $resultadoHistorico['criterios'];
                $indiceGlobal = $resultadoHistorico['indice'];
            } else {
                $promediosCriterios = [
                    'calidad' => 85.0,
                    'limpieza' => 90.0,
                    'temperatura' => 70.0,
                    'atencion' => 88.0,
                    'presentacion' => 80.0,
                ];
                $indiceGlobal = round(array_sum($promediosCriterios) / count($promediosCriterios), 1);
            }
        }

        // Comparativa en puntos porcentuales (pp) respecto al mes anterior completo
        $mesAnteriorInicio = $now->copy()->subMonthNoOverflow()->startOfMonth()->format('Y-m-d');
        $mesAnteriorFin = $now->copy()->subMonthNoOverflow()->endOfMonth()->format('Y-m-d');
        $queryMesAnterior = Encuesta::whereBetween('fecha', [$mesAnteriorInicio, $mesAnteriorFin])
            ->when(!empty($disabledDates), fn ($q) => $q->whereNotIn('fecha', $disabledDates));
        $totalMesAnterior = (clone $queryMesAnterior)->count();

        $indiceMesAnterior = null;
        $variacionPP = null;
        if ($totalMesAnterior > 0) {
            $resultadoMesAnterior = $this->calcularPromediosIsu($queryMesAnterior);
            $indiceMesAnterior = $resultadoMesAnterior['indice'];
            $variacionPP = round($indiceGlobal - $indiceMesAnterior, 1);
        }

        // Sección 4: Análisis de Tendencia Trimestral (Últimos 4 meses utilizando Promedio Conversión)
        $tendenciaTrimestral = [];
        $sampleTrends = [0, 0, 0, 5];
        for ($i = 3; $i >= 0; $i--) {
            $mesIterado = $now->copy()->subMonths($i);
            $startM = $mesIterado->copy()->startOfMonth()->format('Y-m-d');
            $endM = $mesIterado->copy()->endOfMonth()->format('Y-m-d');

            $promedioMes = Encuesta::whereBetween('fecha', [$startM, $endM])->avg('conversion');

            $tendenciaTrimestral[] = [
                'mes' => mb_convert_case($mesIterado->translatedFormat('M'), MB_CASE_TITLE, 'UTF-8'),
                'year' => $mesIterado->year,
                'promedio_conversion' => $promedioMes !== null ? round($promedioMes, 1) : $sampleTrends[3 - $i],
            ];
        }

        // Obtención de hasta 10 comentarios aleatorios no vacíos estrictamente dentro del rango del período seleccionado
        $comentariosAleatorios = Encuesta::whereBetween('fecha', [$fechaInicio->format('Y-m-d'), $fechaFin->format('Y-m-d')])
            ->whereNotNull('comentarios')
            ->where('comentarios', '!=', '')
            ->whereRaw("TRIM(REPLACE(REPLACE(REPLACE(comentarios, '\r', ''), '\n', ''), '\t', '')) != ''")
            ->inRandomOrder()
            ->limit(10)
            ->get(['id', 'comentarios', 'fecha', 'calificacion']);

        // Trazabilidad en canal dedicado 'isu_report'
        Log::channel('isu_report')->info('Generación de Informe ISU consultada', [
            'usuario_id' => auth()->id(),
            'usuario_nombre' => auth()->user()->name ?? 'Desconocido',
            'ip' => $request->ip(),
            'periodo_seleccionado' => $periodo,
            'fecha_inicio' => $fechaInicio->format('Y-m-d'),
            'fecha_fin' => $fechaFin->format('Y-m-d'),
            'total_encuestas' => $totalEncuestas,
            'indice_global' => $indiceGlobal,
            'indice_mes_anterior' => $indiceMesAnterior,
            'variacion_pp' => $variacionPP,
            'promedios_criterios' => $promediosCriterios,
            'comentarios_aleatorios_count' => $comentariosAleatorios->count(),
            'medidor_distribucion' => 'proporcional_3_sectores',
        ]);

        return view('reportes.isu', compact(
            'periodo',
            'periodoTitulo',
            'fechaInicio',
            'fechaFin',
            'totalEncuestas',
            'promediosCriterios',
            'indiceGlobal',
            'indiceMesAnterior',
            'variacionPP',
            'tendenciaTrimestral',
            'comentariosAleatorios'
        ));
    }

    /**
     * Calcula los promedios por criterio y el índice global ISU para una consulta de encuestas.
     */
    private function calcularPromediosIsu($query): array
    {
        $criterios = [
            'calidad' => round((clone $query)->avg('calidad_alimentos_conversion') ?? 85, 1),
            'limpieza' => round((clone $query)->avg('limpieza_higiene_conversion') ?? 90, 1),
            'temperatura' => round((clone $query)->avg('temperatura_adecuada_conversion') ?? 70, 1),
            'atencion' => round((clone $query)->avg('atencion_eficiencia_conversion') ?? 88, 1),
            'presentacion' => round((clone $query)->avg('presentacion_conversion') ?? 80, 1),
        ];

        return [
            'criterios' => $criterios,
            'indice' => round(array_sum($criterios) / count($criterios), 1),
        ];
    }

    /**
     * Muestra la vista del reporte detallado de reservaciones por día.
     * Si no se aplican filtros de fecha, toma por defecto la fecha del día actual.
     */
    public function reservas(Request $request)
    {
        $departamentos = Empleado::select('departamento')
            ->whereNotNull('departamento')
            ->where('departamento', '!=', '')
            ->distinct()
            ->orderBy('departamento')
            ->pluck('departamento');

        // Si no se proporcionaron fechas explícitas, usar por defecto la fecha del día actual
        $hasCustomDateFilter = $request->filled('fecha_inicio') || $request->filled('fecha_fin');

        $fechaInicio = $request->input('fecha_inicio', Carbon::today()->format('Y-m-d'));
        $fechaFin = $request->input('fecha_fin', Carbon::today()->format('Y-m-d'));

        // Consulta base sobre Reservacion con relación a Empleado y Evento Especial (excluyendo días inhábiles sin evento)
        $disabledDates = DiaInhabil::getDisabledDatesForReports();
        $query = Reservacion::with(['empleado', 'eventoEspecial', 'eventoEspecialHorario'])
            ->whereHas('empleado')
            ->when(!empty($disabledDates), fn ($q) => $q->whereNotIn('fecha', $disabledDates));

        if ($request->filled('tipo_servicio')) {
            if ($request->input('tipo_servicio') === 'evento_especial') {
                $query->whereNotNull('evento_especial_id');
            } elseif ($request->input('tipo_servicio') === 'ordinario') {
                $query->whereNull('evento_especial_id');
            }
        }

        if ($fechaInicio) {
            $query->whereDate('fecha', '>=', $fechaInicio);
        }
        if ($fechaFin) {
            $query->whereDate('fecha', '<=', $fechaFin);
        }

        // Filtro por Búsqueda (Nombre o Número de Empleado)
        if ($request->filled('search')) {
            $search = $request->input('search');
            $query->whereHas('empleado', function ($q) use ($search) {
                $q->where('nombre', 'like', "%{$search}%")
                  ->orWhere('numero_empleado', 'like', "%{$search}%")
                  ->orWhere('correo', 'like', "%{$search}%");
            });
        }

        // Filtro por Departamento
        if ($request->filled('departamento')) {
            $dept = $request->input('departamento');
            $query->whereHas('empleado', function ($q) use ($dept) {
                $q->where('departamento', $dept);
            });
        }

        // Filtro por Estatus de Empleado (Activo / Inactivo)
        if ($request->filled('estatus')) {
            $estatus = $request->input('estatus') === '1';
            $query->whereHas('empleado', function ($q) use ($estatus) {
                $q->where('activo', $estatus);
            });
        }

        // Filtro por Asistencia al Comedor (acudio / pendiente)
        if ($request->filled('estatus_asistencia')) {
            $estAsistencia = $request->input('estatus_asistencia');
            if ($estAsistencia === 'acudio') {
                $query->whereHas('empleado.registrosComedor', function ($q) {
                    $q->whereColumn('registro_comedors.fecha', 'reservaciones.fecha');
                });
            } elseif ($estAsistencia === 'pendiente') {
                $query->whereDoesntHave('empleado.registrosComedor', function ($q) {
                    $q->whereColumn('registro_comedors.fecha', 'reservaciones.fecha');
                });
            }
        }

        // Filtro por Horario Reservado
        if ($request->filled('hora')) {
            $query->where('hora', $request->input('hora'));
        }

        // Filtro por Estatus de Reservación (activa / cancelada / pendiente)
        if ($request->filled('estatus_reserva')) {
            $query->where('estatus', $request->input('estatus_reserva'));
        }

        // Rango de registros por página (Default: 25. Opciones: 25, 50, 75, 100)
        $perPage = (int) $request->input('per_page', 25);
        if (!in_array($perPage, [25, 50, 75, 100])) {
            $perPage = 25;
        }

        // Métricas de Reservación y Asistencia
        $totalReservas = (clone $query)->count();

        // Conteo de cuántos colaboradores con reservación activa ya acudieron al comedor en la fecha de su reservación
        $totalAcudieron = (clone $query)
            ->where('estatus', 'activa')
            ->whereHas('empleado.registrosComedor', function ($q) {
                $q->whereColumn('registro_comedors.fecha', 'reservaciones.fecha');
            })
            ->count();

        $totalCanceladas = (clone $query)->where('estatus', 'cancelada')->count();
        $totalPendientes = (clone $query)->where('estatus', 'pendiente')->count();

        // Paginación dinámica ordenada por fecha y hora ascendente
        $reservas = $query->orderBy('fecha', 'desc')
                          ->orderBy('hora', 'asc')
                          ->paginate($perPage)
                          ->withQueryString();

        // Mapa de asistencias para las reservaciones paginadas (1 sola consulta optimizada)
        $empleadosIds = $reservas->pluck('empleado_id')->unique();
        $fechas = $reservas->pluck('fecha')->unique();

        $asistenciasMap = RegistroComedor::whereIn('empleado_id', $empleadosIds)
            ->whereIn('fecha', $fechas)
            ->get(['empleado_id', 'fecha'])
            ->mapWithKeys(function ($item) {
                $fechaStr = ($item->fecha instanceof Carbon) ? $item->fecha->toDateString() : (string)$item->fecha;
                return [$item->empleado_id . '_' . $fechaStr => true];
            })
            ->toArray();

        $hasFilters = $request->anyFilled(['search', 'departamento', 'estatus', 'estatus_asistencia', 'fecha_inicio', 'fecha_fin', 'hora', 'estatus_reserva']) || $request->filled('per_page');

        // Trazabilidad en canal dedicado 'reservas'
        Log::channel('reservas')->info('Consulta de reporte de reservaciones por día realizada', [
            'usuario_id' => auth()->id(),
            'usuario_nombre' => auth()->user()->name ?? 'Desconocido',
            'ip' => $request->ip(),
            'per_page' => $perPage,
            'fecha_inicio_usada' => $fechaInicio,
            'fecha_fin_usada' => $fechaFin,
            'es_dia_actual_default' => !$hasCustomDateFilter,
            'filtros' => array_filter($request->only(['search', 'departamento', 'estatus', 'estatus_asistencia', 'fecha_inicio', 'fecha_fin', 'hora', 'estatus_reserva', 'per_page'])),
            'total_reservas' => $totalReservas,
            'total_acudieron' => $totalAcudieron,
            'total_canceladas' => $totalCanceladas,
            'total_pendientes' => $totalPendientes,
        ]);

        return view('reportes.reservas', compact(
            'reservas',
            'departamentos',
            'totalReservas',
            'totalAcudieron',
            'totalCanceladas',
            'totalPendientes',
            'asistenciasMap',
            'hasFilters',
            'hasCustomDateFilter',
            'perPage',
            'fechaInicio',
            'fechaFin'
        ));
    }

    /**
     * Genera y descarga el archivo CSV con las reservaciones filtradas.
     */
    public function exportReservasCsv(Request $request)
    {
        $fechaInicio = $request->input('fecha_inicio', Carbon::today()->format('Y-m-d'));
        $fechaFin = $request->input('fecha_fin', Carbon::today()->format('Y-m-d'));

        $disabledDates = DiaInhabil::getDisabledDatesForReports();
        $query = Reservacion::with(['empleado', 'eventoEspecial', 'eventoEspecialHorario'])
            ->whereHas('empleado')
            ->when(!empty($disabledDates), fn ($q) => $q->whereNotIn('fecha', $disabledDates));

        if ($request->filled('tipo_servicio')) {
            if ($request->input('tipo_servicio') === 'evento_especial') {
                $query->whereNotNull('evento_especial_id');
            } elseif ($request->input('tipo_servicio') === 'ordinario') {
                $query->whereNull('evento_especial_id');
            }
        }

        if ($fechaInicio) {
            $query->whereDate('fecha', '>=', $fechaInicio);
        }
        if ($fechaFin) {
            $query->whereDate('fecha', '<=', $fechaFin);
        }

        if ($request->filled('search')) {
            $search = $request->input('search');
            $query->whereHas('empleado', function ($q) use ($search) {
                $q->where('nombre', 'like', "%{$search}%")
                  ->orWhere('numero_empleado', 'like', "%{$search}%")
                  ->orWhere('correo', 'like', "%{$search}%");
            });
        }

        if ($request->filled('departamento')) {
            $dept = $request->input('departamento');
            $query->whereHas('empleado', function ($q) use ($dept) {
                $q->where('departamento', $dept);
            });
        }

        if ($request->filled('estatus')) {
            $estatus = $request->input('estatus') === '1';
            $query->whereHas('empleado', function ($q) use ($estatus) {
                $q->where('activo', $estatus);
            });
        }

        if ($request->filled('estatus_asistencia')) {
            $estAsistencia = $request->input('estatus_asistencia');
            if ($estAsistencia === 'acudio') {
                $query->whereHas('empleado.registrosComedor', function ($q) {
                    $q->whereColumn('registro_comedors.fecha', 'reservaciones.fecha');
                });
            } elseif ($estAsistencia === 'pendiente') {
                $query->whereDoesntHave('empleado.registrosComedor', function ($q) {
                    $q->whereColumn('registro_comedors.fecha', 'reservaciones.fecha');
                });
            }
        }

        if ($request->filled('hora')) {
            $query->where('hora', $request->input('hora'));
        }

        if ($request->filled('estatus_reserva')) {
            $query->where('estatus', $request->input('estatus_reserva'));
        }

        $totalExportar = (clone $query)->count();

        // Trazabilidad en canal dedicado 'reservas'
        Log::channel('reservas')->info('Exportación de archivo CSV de reporte de reservaciones generada', [
            'usuario_id' => auth()->id(),
            'usuario_nombre' => auth()->user()->name ?? 'Desconocido',
            'ip' => $request->ip(),
            'fecha_inicio' => $fechaInicio,
            'fecha_fin' => $fechaFin,
            'filtros' => array_filter($request->only(['search', 'departamento', 'estatus', 'estatus_asistencia', 'fecha_inicio', 'fecha_fin', 'hora', 'estatus_reserva'])),
            'total_registros_exportados' => $totalExportar,
        ]);

        $filename = 'reporte_reservaciones_comedor_' . date('Ymd_His') . '.csv';

        $headers = [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
            'Pragma' => 'no-cache',
            'Cache-Control' => 'must-revalidate, post-check=0, pre-check=0',
            'Expires' => '0',
        ];

        $callback = function () use ($query) {
            $handle = fopen('php://output', 'w');

            // BOM para compatibilidad con Microsoft Excel UTF-8
            fprintf($handle, chr(0xEF) . chr(0xBB) . chr(0xBF));

            fputcsv($handle, [
                'ID Reservación',
                'Nº Empleado',
                'Nombre del Colaborador',
                'Correo Electrónico',
                'Departamento',
                'Puesto',
                'Estatus Empleado',
                'Fecha Reservación',
                'Horario Reservado',
                'Estatus Reservación',
                'Asistencia al Comedor',
                'Fecha de Registro'
            ]);

            $query->orderBy('fecha', 'desc')
                  ->orderBy('hora', 'asc')
                  ->chunk(200, function ($reservas) use ($handle) {
                      $empleadosIds = $reservas->pluck('empleado_id')->unique();
                      $fechas = $reservas->pluck('fecha')->unique();

                      $asistenciasMap = RegistroComedor::whereIn('empleado_id', $empleadosIds)
                          ->whereIn('fecha', $fechas)
                          ->get(['empleado_id', 'fecha'])
                          ->mapWithKeys(function ($item) {
                              $fechaStr = ($item->fecha instanceof Carbon) ? $item->fecha->toDateString() : (string)$item->fecha;
                              return [$item->empleado_id . '_' . $fechaStr => true];
                          })
                          ->toArray();

                      foreach ($reservas as $reserva) {
                          $emp = $reserva->empleado;
                          $fechaStr = $reserva->fecha ? Carbon::parse($reserva->fecha)->toDateString() : '';
                          $keyAsistencia = $reserva->empleado_id . '_' . $fechaStr;
                          $acudio = isset($asistenciasMap[$keyAsistencia]);

                          $estatusReserva = ucfirst($reserva->estatus ?? 'activa');
                          $asistenciaTexto = $reserva->estatus === 'cancelada' ? 'Cancelada' : ($acudio ? 'Sí (Acudió)' : 'No (Sin Asistencia)');

                          fputcsv($handle, [
                              $reserva->id,
                              $emp->numero_empleado ?? '',
                              $emp->nombre ?? '',
                              $emp->correo ?? '',
                              $emp->departamento ?? 'Sin departamento',
                              $emp->puesto ?? 'Sin puesto',
                              $emp->activo ? 'Activo' : 'Inactivo',
                              $reserva->fecha ? Carbon::parse($reserva->fecha)->format('d/m/Y') : '',
                              $reserva->hora ? $reserva->hora . ' p.m.' : '',
                              $estatusReserva,
                              $asistenciaTexto,
                              $reserva->created_at ? $reserva->created_at->format('d/m/Y H:i:s') : '',
                          ]);
                      }
                  });

            fclose($handle);
        };

        return new StreamedResponse($callback, 200, $headers);
    }
}

