<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4">
            <div>
                <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                    {{ __('Reporte de Reservaciones por Día') }}
                </h2>
                <p class="text-xs text-gray-500 mt-1">
                    Consulta detallada de reservaciones de comedor por colaborador y horario, trazabilidad de asistencia y estado de reservaciones.
                </p>
            </div>
            <a href="{{ route('reportes.reservas_export', request()->query()) }}"
                class="inline-flex items-center px-4 py-2.5 bg-emerald-600 hover:bg-emerald-700 active:bg-emerald-800 text-white rounded-xl font-bold text-xs uppercase tracking-wider shadow-sm transition duration-150 gap-2"
                title="Descargar reporte de reservaciones en formato CSV para Excel">
                <svg class="w-4 h-4 text-emerald-100" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                        d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                </svg>
                Descargar Reservas CSV
            </a>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="w-full max-w-[95%] lg:max-w-[90%] mx-auto sm:px-6 lg:px-8 space-y-6">

            <!-- TARJETAS DE RESUMEN DE MÉTRICAS -->
            <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                <!-- 1. TOTAL RESERVACIONES REGISTRADAS -->
                <div class="bg-white p-6 rounded-2xl shadow-sm border border-gray-100 flex items-center justify-between">
                    <div>
                        <p class="text-xs font-bold text-gray-400 uppercase tracking-wider">Total Reservaciones Registradas</p>
                        <h3 class="text-3xl font-extrabold text-indigo-600 mt-1">
                            {{ number_format($totalReservas) }}
                        </h3>
                        <p class="text-xs text-gray-400 mt-0.5">En el rango filtrado</p>
                    </div>
                    <div class="p-3.5 bg-indigo-50 text-indigo-600 rounded-2xl">
                        <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                        </svg>
                    </div>
                </div>

                <!-- 2. CUÁNTAS YA ACUDIERON (ASISTENCIA AL COMEDOR) -->
                <div class="bg-white p-6 rounded-2xl shadow-sm border border-gray-100 flex items-center justify-between">
                    <div>
                        <p class="text-xs font-bold text-gray-400 uppercase tracking-wider">Acudieron al Comedor</p>
                        <div class="flex items-baseline gap-2 mt-1">
                            <h3 class="text-3xl font-extrabold text-emerald-600">
                                {{ number_format($totalAcudieron) }}
                            </h3>
                            <span class="text-xs font-bold px-2 py-0.5 rounded-full bg-emerald-50 text-emerald-700 border border-emerald-100">
                                {{ $totalReservas > 0 ? round(($totalAcudieron / $totalReservas) * 100, 1) : 0 }}% Asistencia
                            </span>
                        </div>
                        <p class="text-xs text-emerald-600 font-semibold mt-0.5">Colaboradores que asistieron</p>
                    </div>
                    <div class="p-3.5 bg-emerald-50 text-emerald-600 rounded-2xl">
                        <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                    </div>
                </div>

                <!-- 3. CANCELADAS / RANGO -->
                <div class="bg-white p-6 rounded-2xl shadow-sm border border-gray-100 flex items-center justify-between">
                    <div>
                        <p class="text-xs font-bold text-gray-400 uppercase tracking-wider">Reservaciones Canceladas</p>
                        <h3 class="text-3xl font-extrabold text-rose-600 mt-1">
                            {{ number_format($totalCanceladas) }}
                        </h3>
                        <p class="text-xs text-gray-400 mt-0.5">
                            Del {{ \Carbon\Carbon::parse($fechaInicio)->format('d/m/Y') }} al {{ \Carbon\Carbon::parse($fechaFin)->format('d/m/Y') }}
                        </p>
                    </div>
                    <div class="p-3.5 bg-rose-50 text-rose-600 rounded-2xl">
                        <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M10 14l2-2m0 0l2-2m-2 2l-2-2m2 2l2 2m7-2a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                    </div>
                </div>
            </div>

            <!-- PANEL DE FILTROS Y RANGO DE FECHAS -->
            <div class="bg-white p-6 rounded-2xl shadow-sm border border-gray-100">
                <h3 class="text-sm font-bold text-gray-700 uppercase tracking-wider mb-4 flex items-center gap-2">
                    <svg class="w-4 h-4 text-indigo-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M3 4a1 1 0 011-1h16a1 1 0 011 1v2.586a1 1 0 01-.293.707l-6.414 6.414a1 1 0 00-.293.707V17l-4 4v-6.586a1 1 0 00-.293-.707L3.293 7.293A1 1 0 013 6.586V4z" />
                    </svg>
                    Filtros de Búsqueda y Rango de Fechas
                </h3>

                <form method="GET" action="{{ route('reportes.reservas') }}" class="space-y-4 w-full">

                    <!-- PRIMERA FILA: BÚSQUEDA Y DEPARTAMENTO -->
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4 w-full pt-3 border-t border-gray-100">
                        <!-- 1. BÚSQUEDA POR NOMBRE / NÚMERO / CORREO -->
                        <div class="w-full">
                            <label for="search" class="block text-xs font-semibold text-gray-600 mb-1.5">Nombre, Nº Empleado o Correo</label>
                            <input type="text" name="search" id="search" value="{{ request('search') }}"
                                placeholder="Buscar por número, nombre o correo de colaborador..."
                                class="w-full h-10 text-sm rounded-xl border-gray-300 shadow-2xs focus:border-indigo-500 focus:ring-indigo-500" />
                        </div>

                        <!-- 2. FILTRO DEPARTAMENTO -->
                        <div class="w-full">
                            <label for="departamento" class="block text-xs font-semibold text-gray-600 mb-1.5">Departamento</label>
                            <select name="departamento" id="departamento"
                                class="w-full h-10 text-sm rounded-xl border-gray-300 shadow-2xs focus:border-indigo-500 focus:ring-indigo-500">
                                <option value="">Todos los departamentos</option>
                                @foreach ($departamentos as $dept)
                                    <option value="{{ $dept }}" {{ request('departamento') == $dept ? 'selected' : '' }}>
                                        {{ $dept }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <!-- SEGUNDA FILA: ASISTENCIA, HORARIO RESERVADO, TIPO SERVICIO Y ESTATUS RESERVA -->
                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 w-full pt-3 border-t border-gray-100">
                        <!-- 3. ASISTENCIA AL COMEDOR -->
                        <div class="w-full">
                            <label for="estatus_asistencia" class="block text-xs font-semibold text-gray-600 mb-1.5">Asistencia al Comedor</label>
                            <select name="estatus_asistencia" id="estatus_asistencia"
                                class="w-full h-10 text-sm rounded-xl border-gray-300 shadow-2xs focus:border-indigo-500 focus:ring-indigo-500">
                                <option value="">Todas las asistencias</option>
                                <option value="acudio" {{ request('estatus_asistencia') === 'acudio' ? 'selected' : '' }}>Acudió</option>
                                <option value="pendiente" {{ request('estatus_asistencia') === 'pendiente' ? 'selected' : '' }}>Pendiente / Sin registro</option>
                            </select>
                        </div>

                        <!-- 4. HORARIO RESERVADO -->
                        <div class="w-full">
                            <label for="hora" class="block text-xs font-semibold text-gray-600 mb-1.5">Horario Reservado</label>
                            <select name="hora" id="hora"
                                class="w-full h-10 text-sm rounded-xl border-gray-300 shadow-2xs focus:border-indigo-500 focus:ring-indigo-500">
                                <option value="">Todos los horarios</option>
                                <option value="12:30" {{ request('hora') === '12:30' ? 'selected' : '' }}>12:30 p.m.</option>
                                <option value="13:15" {{ request('hora') === '13:15' ? 'selected' : '' }}>1:15 p.m.</option>
                                <option value="14:00" {{ request('hora') === '14:00' ? 'selected' : '' }}>2:00 p.m.</option>
                                <option value="14:45" {{ request('hora') === '14:45' ? 'selected' : '' }}>2:45 p.m.</option>
                                <option value="15:30" {{ request('hora') === '15:30' ? 'selected' : '' }}>3:30 p.m.</option>
                            </select>
                        </div>

                        <!-- 5. MODALIDAD / EVENTOS ESPECIALES -->
                        <div class="w-full">
                            <label for="tipo_servicio" class="block text-xs font-semibold text-gray-600 mb-1.5">Modalidad de Servicio</label>
                            <select name="tipo_servicio" id="tipo_servicio"
                                class="w-full h-10 text-sm rounded-xl border-gray-300 shadow-2xs focus:border-indigo-500 focus:ring-indigo-500">
                                <option value="">Ordinario + Eventos Especiales</option>
                                <option value="ordinario" {{ request('tipo_servicio') === 'ordinario' ? 'selected' : '' }}>Solo Horario Ordinario</option>
                                <option value="evento_especial" {{ request('tipo_servicio') === 'evento_especial' ? 'selected' : '' }}>Solo Eventos Especiales</option>
                            </select>
                        </div>

                        <!-- 6. ESTATUS RESERVA -->
                        <div class="w-full">
                            <label for="estatus_reserva" class="block text-xs font-semibold text-gray-600 mb-1.5">Estatus Reserva</label>
                            <select name="estatus_reserva" id="estatus_reserva"
                                class="w-full h-10 text-sm rounded-xl border-gray-300 shadow-2xs focus:border-indigo-500 focus:ring-indigo-500">
                                <option value="">Todos los estados</option>
                                <option value="activa" {{ request('estatus_reserva') === 'activa' ? 'selected' : '' }}>Activas</option>
                                <option value="cancelada" {{ request('estatus_reserva') === 'cancelada' ? 'selected' : '' }}>Canceladas</option>
                                <option value="pendiente" {{ request('estatus_reserva') === 'pendiente' ? 'selected' : '' }}>Pendientes</option>
                            </select>
                        </div>
                    </div>

                    <!-- TERCERA FILA: FECHA INICIO, FECHA FIN Y REGISTROS POR PÁGINA -->
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 w-full pt-3 border-t border-gray-100">
                        <div>
                            <label for="fecha_inicio" class="block text-xs font-semibold text-gray-600 mb-1.5">Fecha Inicio Reservas</label>
                            <input type="date" name="fecha_inicio" id="fecha_inicio" value="{{ $fechaInicio }}"
                                class="w-full h-10 text-sm rounded-xl border-gray-300 shadow-2xs focus:border-indigo-500 focus:ring-indigo-500 bg-amber-50/30" />
                        </div>

                        <div>
                            <label for="fecha_fin" class="block text-xs font-semibold text-gray-600 mb-1.5">Fecha Fin Reservas</label>
                            <input type="date" name="fecha_fin" id="fecha_fin" value="{{ $fechaFin }}"
                                class="w-full h-10 text-sm rounded-xl border-gray-300 shadow-2xs focus:border-indigo-500 focus:ring-indigo-500 bg-amber-50/30" />
                        </div>

                        <div>
                            <label for="per_page" class="block text-xs font-semibold text-gray-600 mb-1.5">Registros por Página</label>
                            <select name="per_page" id="per_page" onchange="this.form.submit()"
                                class="w-full h-10 text-sm rounded-xl border-gray-300 shadow-2xs focus:border-indigo-500 focus:ring-indigo-500 bg-gray-50 font-medium">
                                <option value="25" {{ $perPage == 25 ? 'selected' : '' }}>25 por página (por defecto)</option>
                                <option value="50" {{ $perPage == 50 ? 'selected' : '' }}>50 por página</option>
                                <option value="75" {{ $perPage == 75 ? 'selected' : '' }}>75 por página</option>
                                <option value="100" {{ $perPage == 100 ? 'selected' : '' }}>100 por página</option>
                            </select>
                        </div>
                    </div>

                    <!-- TERCERA FILA: BOTONES DE ACCIÓN -->
                    <div class="flex flex-col sm:flex-row items-center justify-between gap-4 w-full pt-3 border-t border-gray-100">
                        <div class="text-xs text-gray-500 font-medium">
                            @if(!$hasCustomDateFilter)
                                <span class="inline-flex items-center px-2.5 py-1 rounded-lg bg-indigo-50 text-indigo-700 font-semibold gap-1 border border-indigo-100">
                                    <svg class="w-3.5 h-3.5 text-indigo-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                                    </svg>
                                    Mostrando automáticamente las reservaciones del Día Actual ({{ \Carbon\Carbon::parse($fechaInicio)->format('d/m/Y') }})
                                </span>
                            @else
                                <span class="inline-flex items-center px-2.5 py-1 rounded-lg bg-amber-100 text-amber-800 font-semibold gap-1">
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                                    </svg>
                                    Filtro Rango Reservaciones: {{ \Carbon\Carbon::parse($fechaInicio)->format('d/m/Y') }} al {{ \Carbon\Carbon::parse($fechaFin)->format('d/m/Y') }}
                                </span>
                            @endif
                        </div>

                        <div class="flex items-center gap-3 w-full sm:w-auto">
                            <button type="submit"
                                class="flex-1 sm:flex-none h-10 inline-flex items-center justify-center px-6 bg-indigo-600 hover:bg-indigo-700 active:bg-indigo-800 text-white rounded-xl text-xs font-bold uppercase tracking-wider transition shadow-2xs gap-2 whitespace-nowrap">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                                </svg>
                                Filtrar Resultados
                            </button>

                            @if ($hasFilters)
                                <a href="{{ route('reportes.reservas') }}"
                                    class="h-10 inline-flex items-center justify-center px-4 bg-gray-100 hover:bg-gray-200 text-gray-700 rounded-xl text-xs font-semibold transition whitespace-nowrap"
                                    title="Limpiar filtros (Regresa al día actual por defecto)">
                                    Limpiar Filtros
                                </a>
                            @endif
                        </div>
                    </div>

                </form>
            </div>

            <!-- TABLA DE RESERVACIONES DETALLADAS -->
            <div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden">

                <!-- PAGINADOR SUPERIOR -->
                @if ($reservas->hasPages())
                    <div class="px-6 py-3 border-b border-gray-100 bg-gray-50/80 flex flex-col sm:flex-row justify-between items-center gap-2">
                        <span class="text-xs text-gray-500 font-medium">
                            Mostrando del <strong>{{ $reservas->firstItem() }}</strong> al
                            <strong>{{ $reservas->lastItem() }}</strong> de
                            <strong>{{ number_format($reservas->total()) }}</strong> reservaciones registradas
                        </span>
                        <div class="text-xs">
                            {{ $reservas->links() }}
                        </div>
                    </div>
                @endif

                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200">
                        <thead class="bg-gray-50">
                            <tr>
                                <th scope="col" class="px-6 py-3.5 text-left text-xs font-bold text-gray-500 uppercase tracking-wider">
                                    Nº Empleado
                                </th>
                                <th scope="col" class="px-6 py-3.5 text-left text-xs font-bold text-gray-500 uppercase tracking-wider">
                                    Colaborador
                                </th>
                                <th scope="col" class="px-6 py-3.5 text-left text-xs font-bold text-gray-500 uppercase tracking-wider">
                                    Correo Electrónico
                                </th>
                                <th scope="col" class="px-6 py-3.5 text-center text-xs font-bold text-gray-500 uppercase tracking-wider">
                                    Horario Reservado
                                </th>
                                <th scope="col" class="px-6 py-3.5 text-center text-xs font-bold text-gray-500 uppercase tracking-wider">
                                    Fecha Reservación
                                </th>
                                <th scope="col" class="px-6 py-3.5 text-center text-xs font-bold text-gray-500 uppercase tracking-wider">
                                    Estatus Reserva
                                </th>
                                <th scope="col" class="px-6 py-3.5 text-center text-xs font-bold text-gray-500 uppercase tracking-wider">
                                    Asistencia Al Comedor
                                </th>
                                <th scope="col" class="px-6 py-3.5 text-left text-xs font-bold text-gray-500 uppercase tracking-wider">
                                    Departamento / Puesto
                                </th>
                            </tr>
                        </thead>
                        <tbody class="bg-white divide-y divide-gray-100">
                            @forelse ($reservas as $reserva)
                                @php
                                    $emp = $reserva->empleado;
                                    $fechaObj = $reserva->fecha ? \Carbon\Carbon::parse($reserva->fecha) : null;
                                    $fechaStr = $fechaObj ? $fechaObj->toDateString() : '';
                                    $keyAsistencia = $reserva->empleado_id . '_' . $fechaStr;
                                    $acudio = isset($asistenciasMap[$keyAsistencia]);
                                @endphp
                                <tr class="hover:bg-gray-50/50 transition">
                                    <!-- Nº EMPLEADO -->
                                    <td class="px-6 py-4 whitespace-nowrap text-sm font-semibold text-gray-900 tracking-wider">
                                        {{ $emp->numero_empleado ?? '-' }}
                                    </td>

                                    <!-- NOMBRE -->
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <div class="text-sm font-semibold text-gray-900">{{ $emp->nombre ?? 'Sin nombre' }}</div>
                                    </td>

                                    <!-- CORREO -->
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-600">
                                        {{ $emp->correo ?? '-' }}
                                    </td>

                                    <!-- HORARIO RESERVADO -->
                                    <td class="px-6 py-4 whitespace-nowrap text-center">
                                        @if($reserva->eventoEspecial)
                                            <div class="flex flex-col items-center gap-1">
                                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-lg text-xs font-bold bg-purple-50 text-purple-700 border border-purple-200 font-mono">
                                                    🕒 {{ $reserva->eventoEspecialHorario ? $reserva->eventoEspecialHorario->rango_texto : $reserva->hora }}
                                                </span>
                                                <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold bg-indigo-50 text-indigo-700 border border-indigo-200">
                                                    ✨ {{ $reserva->eventoEspecial->nombre }}
                                                </span>
                                            </div>
                                        @else
                                            <span class="inline-flex items-center px-3 py-1 rounded-lg text-xs font-bold bg-indigo-50 text-indigo-700 border border-indigo-100 font-mono">
                                                🕒 {{ $reserva->hora ? $reserva->hora . ' p.m.' : '-' }}
                                            </span>
                                        @endif
                                    </td>

                                    <!-- FECHA DE RESERVACIÓN -->
                                    <td class="px-6 py-4 whitespace-nowrap text-center text-sm font-semibold text-gray-900">
                                        {{ $fechaObj ? $fechaObj->format('d/m/Y') : '-' }}
                                    </td>

                                    <!-- ESTATUS RESERVACIÓN -->
                                    <td class="px-6 py-4 whitespace-nowrap text-center text-sm">
                                        @if (($reserva->estatus ?? 'activa') === 'cancelada')
                                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-bold bg-rose-100 text-rose-800 border border-rose-200">
                                                🚫 Cancelada
                                            </span>
                                        @elseif (($reserva->estatus ?? 'activa') === 'pendiente')
                                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-bold bg-amber-100 text-amber-800 border border-amber-200">
                                                ⏳ Pendiente
                                            </span>
                                        @else
                                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-bold bg-emerald-100 text-emerald-800 border border-emerald-200">
                                                ✅ Activa
                                            </span>
                                        @endif
                                    </td>

                                    <!-- ASISTENCIA AL COMEDOR (ACUDIÓ) -->
                                    <td class="px-6 py-4 whitespace-nowrap text-center text-sm">
                                        @if (($reserva->estatus ?? 'activa') === 'cancelada')
                                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-bold bg-gray-100 text-gray-600 border border-gray-200">
                                                ⚪ Cancelada
                                            </span>
                                        @elseif ($acudio)
                                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-bold bg-emerald-500 text-white shadow-2xs">
                                                🟢 Acudió
                                            </span>
                                        @else
                                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-amber-50 text-amber-700 border border-amber-200">
                                                🟡 Pendiente / Sin registro
                                            </span>
                                        @endif
                                    </td>

                                    <!-- DEPARTAMENTO Y PUESTO -->
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-600">
                                        <div class="font-medium text-gray-900">{{ $emp->departamento ?? 'Sin departamento' }}</div>
                                        <div class="text-xs text-gray-400">{{ $emp->puesto ?? 'Sin puesto' }}</div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="8" class="px-6 py-12 text-center text-gray-500">
                                        <svg class="w-12 h-12 text-gray-300 mx-auto mb-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                                        </svg>
                                        <p class="text-base font-semibold text-gray-700">No se encontraron reservaciones para esta fecha</p>
                                        <p class="text-xs text-gray-400 mt-1">Intente cambiando la fecha o ajustando los criterios de búsqueda.</p>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <!-- PAGINADOR INFERIOR -->
                @if ($reservas->hasPages())
                    <div class="px-6 py-4 border-t border-gray-100 bg-gray-50">
                        {{ $reservas->links() }}
                    </div>
                @endif
            </div>

        </div>
    </div>
</x-app-layout>
