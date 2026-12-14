<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div>
                <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                    {{ __('Eventos Especiales') }}
                </h2>
                <p class="text-xs sm:text-sm text-gray-500 mt-1">
                    Habilita días extraordinarios y configura temporalmente la ventana de apertura/cierre de reservas, horarios del servicio y cupos sin alterar el calendario habitual.
                </p>
            </div>
            <div>
                <button type="button"
                    id="btn-nuevo-evento-especial"
                    data-testid="btn-nuevo-evento-especial"
                    onclick="abrirModalCrearEvento()"
                    class="inline-flex items-center gap-2 px-4 py-2.5 bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-semibold rounded-xl shadow-sm hover:shadow transition duration-150">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                    </svg>
                    Registrar Evento Especial
                </button>
            </div>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="w-full max-w-[95%] lg:max-w-[90%] mx-auto px-4 sm:px-6 lg:px-8 space-y-6">

            <!-- AGENDA MENSUAL DE EVENTOS ESPECIALES -->
            @php
                $conteoHabilitados = $eventosMes->where('habilitado', true)->count();
                $conteoDeshabilitados = $eventosMes->where('habilitado', false)->count();
            @endphp
            <div x-data="{
                    filtroEstado: 'todos',
                    conteos: {{ json_encode([
                        'todos' => $eventosMes->count(),
                        'habilitado' => $conteoHabilitados,
                        'deshabilitado' => $conteoDeshabilitados,
                    ]) }},
                    toggleFiltro(estado) {
                        this.filtroEstado = (this.filtroEstado === estado) ? 'todos' : estado;
                    },
                    get totalVisibles() {
                        return this.conteos[this.filtroEstado] ?? 0;
                    }
                 }"
                 class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden"
                 data-testid="calendario-eventos-especiales">

                <div class="p-5 sm:p-6 border-b border-gray-100 flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
                    <div class="flex items-center gap-3">
                        <a href="{{ route('eventos-especiales.index', ['mes' => $mesAnterior]) }}"
                           data-testid="btn-mes-anterior"
                           class="p-2 rounded-lg border border-gray-200 hover:bg-gray-50 text-gray-600 transition"
                           title="Mes anterior">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7" />
                            </svg>
                        </a>
                        <h3 class="text-lg font-bold text-gray-800 capitalize min-w-[180px] text-center"
                            data-testid="titulo-mes-eventos">
                            {{ $mesTitulo }}
                        </h3>
                        <a href="{{ route('eventos-especiales.index', ['mes' => $mesSiguiente]) }}"
                           data-testid="btn-mes-siguiente"
                           class="p-2 rounded-lg border border-gray-200 hover:bg-gray-50 text-gray-600 transition"
                           title="Mes siguiente">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" />
                            </svg>
                        </a>
                        <a href="{{ route('eventos-especiales.index') }}"
                           class="ml-1 px-3 py-1.5 text-xs font-semibold rounded-lg bg-gray-100 hover:bg-gray-200 text-gray-700 transition">
                            Hoy
                        </a>
                    </div>

                    <!-- Filtros rápidos para #agenda-eventos-mes -->
                    <div class="flex flex-wrap items-center gap-2 text-xs font-semibold">
                        <button type="button"
                            @click="filtroEstado = 'todos'"
                            :class="filtroEstado === 'todos' ? 'bg-indigo-600 text-white border-indigo-600 shadow-xs' : 'bg-white text-gray-600 border-gray-200 hover:bg-gray-50'"
                            class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full border transition cursor-pointer">
                            Todos
                        </button>
                        <button type="button"
                            @click="toggleFiltro('habilitado')"
                            :class="filtroEstado === 'habilitado' ? 'ring-2 ring-emerald-500 ring-offset-1 bg-emerald-100 text-emerald-800 border-emerald-300' : 'bg-emerald-50 text-emerald-700 border-emerald-200 hover:bg-emerald-100'"
                            class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full border transition cursor-pointer">
                            <span class="w-2 h-2 rounded-full bg-emerald-500"></span> Reservas Habilitadas
                        </button>
                        <button type="button"
                            @click="toggleFiltro('deshabilitado')"
                            :class="filtroEstado === 'deshabilitado' ? 'ring-2 ring-amber-500 ring-offset-1 bg-amber-100 text-amber-900 border-amber-300' : 'bg-amber-50 text-amber-800 border-amber-200 hover:bg-amber-100'"
                            class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full border transition cursor-pointer">
                            <span class="w-2 h-2 rounded-full bg-amber-500"></span> Deshabilitado (En preparación)
                        </button>
                    </div>
                </div>

                <!-- Agenda del Mes (3 burbujas por fila con Flexbox responsivo) -->
                <div class="p-4 sm:p-5">
                    <div id="agenda-eventos-mes" class="w-full bg-slate-50/60 rounded-xl border border-gray-200 p-4">
                        <div class="flex items-center justify-between mb-3">
                            <h4 class="text-xs font-bold text-gray-600 uppercase tracking-wider">
                                Agenda de Eventos Especiales ({{ $mesTitulo }})
                            </h4>
                            <span class="text-xs font-bold px-2 py-0.5 rounded-full bg-indigo-50 text-indigo-700 border border-indigo-200"
                                  x-text="totalVisibles + (totalVisibles === 1 ? ' evento' : ' eventos')">
                                {{ $eventosMes->count() }} {{ $eventosMes->count() === 1 ? 'evento' : 'eventos' }}
                            </span>
                        </div>

                        <div class="flex flex-wrap gap-3 max-h-[290px] overflow-y-auto pr-1">
                            @forelse($eventosMes as $item)
                                @php
                                    $itemIndividual = $item->fecha_inicio->equalTo($item->fecha_fin);
                                    $itemRango = $itemIndividual
                                        ? $item->fecha_inicio->format('d/m/Y')
                                        : $item->fecha_inicio->format('d/m/Y') . ' - ' . $item->fecha_fin->format('d/m/Y');
                                    $estadoClave = $item->habilitado ? 'habilitado' : 'deshabilitado';
                                    $payloadEditar = [
                                        'id' => $item->id,
                                        'nombre' => $item->nombre,
                                        'descripcion' => $item->descripcion,
                                        'fecha_inicio' => $item->fecha_inicio->format('Y-m-d'),
                                        'fecha_fin' => $item->fecha_fin->format('Y-m-d'),
                                        'fechas_lista' => $item->fechas_lista,
                                        'hora_apertura_reservas' => $item->hora_apertura_reservas,
                                        'hora_cierre_reservas' => $item->hora_cierre_reservas,
                                        'horarios' => $item->horarios->map(fn($h) => [
                                            'id' => $h->id,
                                            'hora_inicio' => $h->hora_inicio,
                                            'hora_fin' => $h->hora_fin,
                                            'etiqueta' => $h->etiqueta,
                                            'cupo' => $h->cupo,
                                        ])->values()->all(),
                                    ];
                                @endphp
                                <div x-show="filtroEstado === 'todos' || filtroEstado === '{{ $estadoClave }}'"
                                     class="w-full md:w-[calc(50%-0.375rem)] lg:w-[calc(33.333%-0.5rem)] flex flex-col justify-between gap-2 bg-white px-3.5 py-3 rounded-xl border border-gray-200 shadow-2xs min-w-0">
                                    <div class="min-w-0">
                                        <div class="flex items-center justify-between gap-2">
                                            <span class="text-xs font-bold text-gray-900 truncate" title="{{ $item->nombre }}">{{ $item->nombre }}</span>
                                            @if($item->habilitado)
                                                <span class="shrink-0 px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-100 text-emerald-800 border border-emerald-200">
                                                    Habilitado
                                                </span>
                                            @else
                                                <span class="shrink-0 px-2 py-0.5 rounded-full text-[10px] font-bold bg-amber-100 text-amber-800 border border-amber-200">
                                                    Deshabilitado
                                                </span>
                                            @endif
                                        </div>
                                        <p class="text-[11px] text-gray-600 mt-1">
                                            📅 <strong>{{ $itemRango }}</strong> ({{ $item->cantidad_dias }} {{ $item->cantidad_dias === 1 ? 'día' : 'días' }})
                                        </p>
                                        <p class="text-[11px] text-gray-500 mt-0.5">
                                            🕒 Ventana reservas: {{ $item->hora_apertura_reservas }} - {{ $item->hora_cierre_reservas }} · {{ $item->horarios->count() }} {{ $item->horarios->count() === 1 ? 'horario' : 'horarios' }}
                                        </p>
                                    </div>
                                    <div class="flex items-center justify-end gap-1.5 pt-1.5 border-t border-gray-100">
                                        <button type="button"
                                            onclick="alternarHabilitadoEvento({{ $item->id }}, {{ $item->habilitado ? 'false' : 'true' }})"
                                            class="px-2.5 py-1 text-[11px] font-semibold rounded-lg border transition {{ $item->habilitado ? 'bg-amber-50 text-amber-800 border-amber-200 hover:bg-amber-100' : 'bg-emerald-50 text-emerald-700 border-emerald-200 hover:bg-emerald-100' }}">
                                            {{ $item->habilitado ? 'Deshabilitar' : 'Habilitar' }}
                                        </button>
                                        <button type="button"
                                            onclick="abrirModalEditarEvento({{ json_encode($payloadEditar) }})"
                                            class="px-2.5 py-1 text-[11px] font-semibold rounded-lg bg-indigo-50 text-indigo-700 hover:bg-indigo-100 border border-indigo-200 transition">
                                            Editar
                                        </button>
                                    </div>
                                </div>
                            @empty
                                <div class="w-full py-8 text-center text-xs text-gray-400 bg-white rounded-xl border border-dashed border-gray-200">
                                    No hay eventos especiales activos en {{ $mesTitulo }}.
                                </div>
                            @endforelse

                            @if($eventosMes->isNotEmpty())
                                <div x-show="totalVisibles === 0" style="display: none;"
                                     class="w-full py-6 text-center text-xs text-gray-400 bg-white rounded-xl border border-dashed border-gray-200">
                                    No hay eventos con ese estado en {{ $mesTitulo }}.
                                </div>
                            @endif
                        </div>
                    </div>
                </div>
            </div>

            <!-- TABLA DE PROGRAMACIONES DE EVENTOS ESPECIALES -->
            <div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden">
                <div class="p-6 border-b border-gray-100 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                    <div>
                        <h3 class="text-lg font-bold text-gray-800">
                            Programación de Eventos y Días Extraordinarios
                        </h3>
                        <p class="text-xs text-gray-500 mt-0.5">
                            Las fechas solo permiten reservaciones públicas cuando el botón de estado está en <strong>Habilitado</strong>. Al concluir la fecha del evento, el sistema retoma automáticamente el horario ordinario.
                        </p>
                    </div>
                </div>

                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200 text-left text-sm" data-testid="tabla-eventos-especiales">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-6 py-3.5 font-semibold text-gray-700 uppercase tracking-wider text-xs">Evento / Ventana</th>
                                <th class="px-6 py-3.5 font-semibold text-gray-700 uppercase tracking-wider text-xs">Fechas Autorizadas</th>
                                <th class="px-6 py-3.5 font-semibold text-gray-700 uppercase tracking-wider text-xs">Horarios y Cupo</th>
                                <th class="px-6 py-3.5 font-semibold text-gray-700 uppercase tracking-wider text-xs text-center">Reservas</th>
                                <th class="px-6 py-3.5 font-semibold text-gray-700 uppercase tracking-wider text-xs text-center">Acceso a Reservas</th>
                                <th class="px-6 py-3.5 font-semibold text-gray-700 uppercase tracking-wider text-xs text-right">Acciones</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 bg-white">
                            @forelse($registros as $reg)
                                @php
                                    $esIndividual = $reg->fecha_inicio->equalTo($reg->fecha_fin);
                                    $rangoTexto = $esIndividual
                                        ? $reg->fecha_inicio->format('d/m/Y')
                                        : $reg->fecha_inicio->format('d/m/Y') . ' - ' . $reg->fecha_fin->format('d/m/Y');
                                    $payloadFila = [
                                        'id' => $reg->id,
                                        'nombre' => $reg->nombre,
                                        'descripcion' => $reg->descripcion,
                                        'fecha_inicio' => $reg->fecha_inicio->format('Y-m-d'),
                                        'fecha_fin' => $reg->fecha_fin->format('Y-m-d'),
                                        'fechas_lista' => $reg->fechas_lista,
                                        'hora_apertura_reservas' => $reg->hora_apertura_reservas,
                                        'hora_cierre_reservas' => $reg->hora_cierre_reservas,
                                        'horarios' => $reg->horarios->map(fn($h) => [
                                            'id' => $h->id,
                                            'hora_inicio' => $h->hora_inicio,
                                            'hora_fin' => $h->hora_fin,
                                            'etiqueta' => $h->etiqueta,
                                            'cupo' => $h->cupo,
                                        ])->values()->all(),
                                    ];
                                @endphp
                                <tr class="hover:bg-gray-50/70 transition" data-testid="fila-evento-{{ $reg->id }}">
                                    <td class="px-6 py-4">
                                        <div class="font-bold text-gray-900 flex items-center gap-2">
                                            <span>{{ $reg->nombre }}</span>
                                            @if(!$reg->isActivo())
                                                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-rose-100 text-rose-700 border border-rose-200">
                                                    Cancelado
                                                </span>
                                            @endif
                                        </div>
                                        @if($reg->descripcion)
                                            <div class="text-xs text-gray-500 mt-0.5 max-w-xs truncate" title="{{ $reg->descripcion }}">
                                                {{ $reg->descripcion }}
                                            </div>
                                        @endif
                                        <div class="text-[11px] text-indigo-600 font-semibold mt-1">
                                            Apertura reservas: {{ $reg->hora_apertura_reservas }} a {{ $reg->hora_cierre_reservas }}
                                        </div>
                                    </td>

                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <div class="font-bold text-gray-900">{{ $rangoTexto }}</div>
                                        <div class="text-xs text-gray-500">
                                            {{ $reg->cantidad_dias }} {{ $reg->cantidad_dias === 1 ? 'fecha autorizada' : 'fechas autorizadas' }}
                                        </div>
                                    </td>

                                    <td class="px-6 py-4">
                                        <div class="flex flex-wrap gap-1.5 max-w-sm">
                                            @foreach($reg->horarios as $h)
                                                <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-lg text-[11px] font-semibold bg-slate-100 text-slate-700 border border-slate-200">
                                                    <span>{{ $h->hora_inicio }}-{{ $h->hora_fin }}</span>
                                                    <span class="text-indigo-600 font-bold">({{ $h->cupo }})</span>
                                                </span>
                                            @endforeach
                                        </div>
                                    </td>

                                    <td class="px-6 py-4 whitespace-nowrap text-center">
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-bold bg-indigo-50 text-indigo-700 border border-indigo-200">
                                            {{ $reg->reservaciones_activas_count ?? 0 }}
                                        </span>
                                    </td>

                                    <td class="px-6 py-4 whitespace-nowrap text-center">
                                        @if($reg->isActivo())
                                            <button type="button"
                                                data-testid="btn-toggle-habilitado-{{ $reg->id }}"
                                                onclick="alternarHabilitadoEvento({{ $reg->id }}, {{ $reg->habilitado ? 'false' : 'true' }})"
                                                class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full text-xs font-bold border transition cursor-pointer {{ $reg->habilitado ? 'bg-emerald-50 text-emerald-700 border-emerald-300 hover:bg-emerald-100' : 'bg-amber-50 text-amber-800 border-amber-300 hover:bg-amber-100' }}">
                                                <span class="w-2 h-2 rounded-full {{ $reg->habilitado ? 'bg-emerald-500' : 'bg-amber-500' }}"></span>
                                                {{ $reg->habilitado ? 'Habilitado (Clic p/ deshabilitar)' : 'Deshabilitado (Clic p/ habilitar)' }}
                                            </button>
                                        @else
                                            <span class="text-xs text-gray-400 italic">Evento cancelado</span>
                                        @endif
                                    </td>

                                    <td class="px-6 py-4 whitespace-nowrap text-right space-x-2">
                                        <button type="button"
                                            data-testid="btn-editar-evento-{{ $reg->id }}"
                                            onclick="abrirModalEditarEvento({{ json_encode($payloadFila) }})"
                                            class="inline-flex items-center px-3 py-1.5 text-xs font-semibold rounded-lg bg-indigo-50 text-indigo-700 hover:bg-indigo-100 border border-indigo-200 transition">
                                            Editar
                                        </button>

                                        @if($reg->isActivo())
                                            <button type="button"
                                                data-testid="btn-cancelar-evento-{{ $reg->id }}"
                                                onclick="cambiarEstatusEvento({{ $reg->id }}, 'cancelado')"
                                                class="inline-flex items-center px-3 py-1.5 text-xs font-semibold rounded-lg bg-rose-50 text-rose-700 hover:bg-rose-100 border border-rose-200 transition">
                                                Cancelar
                                            </button>
                                        @else
                                            <button type="button"
                                                data-testid="btn-reactivar-evento-{{ $reg->id }}"
                                                onclick="cambiarEstatusEvento({{ $reg->id }}, 'activo')"
                                                class="inline-flex items-center px-3 py-1.5 text-xs font-semibold rounded-lg bg-emerald-50 text-emerald-700 hover:bg-emerald-100 border border-emerald-200 transition">
                                                Reactivar
                                            </button>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="px-6 py-10 text-center text-gray-500 text-sm">
                                        No hay eventos especiales registrados todavía.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                @if($registros->hasPages())
                    <div class="px-6 py-4 border-t border-gray-100">
                        {{ $registros->links() }}
                    </div>
                @endif
            </div>
        </div>
    </div>

    <!-- MODAL CREAR / EDITAR EVENTO ESPECIAL -->
    <div id="modal-evento-especial"
         data-testid="modal-evento-especial"
         class="fixed inset-0 z-50 hidden overflow-y-auto bg-slate-900/50 backdrop-blur-xs flex items-center justify-center p-4">
        <div class="bg-white rounded-2xl shadow-xl border border-gray-100 w-full max-w-2xl overflow-hidden max-h-[92vh] flex flex-col">
            <div class="px-6 py-4 border-b border-gray-100 flex items-center justify-between shrink-0">
                <h3 id="modal-evento-titulo" class="text-lg font-bold text-gray-800">
                    Registrar Evento Especial
                </h3>
                <button type="button" onclick="cerrarModalEvento()" class="text-gray-400 hover:text-gray-600 p-1">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>

            <form id="form-evento-especial" onsubmit="guardarEventoEspecial(event)" class="p-6 space-y-4 overflow-y-auto">
                <input type="hidden" id="evento-id" value="">

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label for="input-evento-nombre" class="block text-sm font-semibold text-gray-700 mb-1">
                            Nombre del Evento
                        </label>
                        <input type="text" id="input-evento-nombre" data-testid="input-evento-nombre" maxlength="255" required
                               placeholder="Ej. Evento Interno, Comida Anual..."
                               class="w-full rounded-xl border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 text-sm">
                    </div>
                    <div>
                        <label for="input-evento-descripcion" class="block text-sm font-semibold text-gray-700 mb-1">
                            Descripción (Opcional)
                        </label>
                        <input type="text" id="input-evento-descripcion" maxlength="500"
                               placeholder="Detalle breve del servicio extraordinario"
                               class="w-full rounded-xl border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 text-sm">
                    </div>
                </div>

                <!-- Modalidad de Fechas -->
                <div>
                    <label class="block text-xs font-semibold text-gray-500 uppercase tracking-wider mb-2">
                        Selección de Fechas (Solo aplica a las fechas indicadas)
                    </label>
                    <div class="grid grid-cols-3 gap-2">
                        <button type="button" id="btn-ev-individual" onclick="setModalidadEvento('individual')"
                                class="px-3 py-2 rounded-xl border text-xs font-bold transition bg-indigo-600 text-white border-indigo-600">
                            1 Día
                        </button>
                        <button type="button" id="btn-ev-rango" onclick="setModalidadEvento('rango')"
                                class="px-3 py-2 rounded-xl border text-xs font-bold transition bg-white text-gray-700 border-gray-300 hover:bg-gray-50">
                            Varios Días (Rango)
                        </button>
                        <button type="button" id="btn-ev-seleccionadas" onclick="setModalidadEvento('seleccionadas')"
                                class="px-3 py-2 rounded-xl border text-xs font-bold transition bg-white text-gray-700 border-gray-300 hover:bg-gray-50">
                            Fechas Específicas
                        </button>
                    </div>
                </div>

                <!-- Inputs de Fecha Individual / Rango -->
                <div id="panel-fechas-rango" class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label for="input-ev-fecha-inicio" class="block text-sm font-semibold text-gray-700 mb-1">
                            Fecha de inicio
                        </label>
                        <input type="date" id="input-ev-fecha-inicio" data-testid="input-ev-fecha-inicio"
                               class="w-full rounded-xl border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 text-sm">
                    </div>
                    <div id="grupo-ev-fecha-fin" class="hidden">
                        <label for="input-ev-fecha-fin" class="block text-sm font-semibold text-gray-700 mb-1">
                            Fecha de fin
                        </label>
                        <input type="date" id="input-ev-fecha-fin" data-testid="input-ev-fecha-fin"
                               class="w-full rounded-xl border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 text-sm">
                    </div>
                </div>

                <!-- Panel de Fechas Específicas Seleccionadas -->
                <div id="panel-fechas-seleccionadas" class="hidden space-y-2 bg-slate-50 p-3.5 rounded-xl border border-gray-200">
                    <div class="flex items-center gap-2">
                        <input type="date" id="input-agregar-fecha"
                               class="flex-1 rounded-xl border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 text-sm">
                        <button type="button" onclick="agregarFechaEspecifica()"
                                class="px-3.5 py-2 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-bold transition">
                            + Agregar Fecha
                        </button>
                    </div>
                    <div id="lista-fechas-chips" class="flex flex-wrap gap-1.5 pt-1"></div>
                </div>

                <!-- Ventana Temporal de Apertura y Cierre de Reservas -->
                <div class="bg-indigo-50/50 p-3.5 rounded-xl border border-indigo-100">
                    <label class="block text-xs font-bold text-indigo-900 uppercase tracking-wider mb-2">
                        Ventana Temporal para Realizar Reservas
                    </label>
                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <label for="input-hora-apertura" class="block text-xs font-semibold text-gray-700 mb-1">
                                Hora Apertura Reservas
                            </label>
                            <input type="time" id="input-hora-apertura" data-testid="input-hora-apertura" value="08:00" required
                                   class="w-full rounded-xl border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 text-sm">
                        </div>
                        <div>
                            <label for="input-hora-cierre" class="block text-xs font-semibold text-gray-700 mb-1">
                                Hora Cierre Reservas
                            </label>
                            <input type="time" id="input-hora-cierre" data-testid="input-hora-cierre" value="20:00" required
                                   class="w-full rounded-xl border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 text-sm">
                        </div>
                    </div>
                </div>

                <!-- Configuración de Horarios del Servicio y Cupos -->
                <div class="space-y-2.5">
                    <div class="flex items-center justify-between">
                        <label class="block text-xs font-bold text-gray-700 uppercase tracking-wider">
                            Horarios del Servicio y Cupo por Horario
                        </label>
                        <button type="button" onclick="agregarFilaHorario()"
                                class="px-3 py-1 rounded-lg bg-emerald-50 text-emerald-700 hover:bg-emerald-100 border border-emerald-200 text-xs font-bold transition">
                            + Agregar Horario
                        </button>
                    </div>
                    <div id="contenedor-horarios-evento" class="space-y-2"></div>
                </div>

                <div class="pt-3 border-t border-gray-100 flex justify-end gap-2">
                    <button type="button" onclick="cerrarModalEvento()"
                            class="px-4 py-2 rounded-xl border border-gray-300 text-gray-700 text-sm font-semibold hover:bg-gray-50 transition">
                        Cerrar
                    </button>
                    <button type="submit" data-testid="btn-guardar-evento"
                            class="px-5 py-2 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-semibold shadow-sm transition">
                        Guardar Programación
                    </button>
                </div>
            </form>
        </div>
    </div>

    <script>
        const EVENTOS_ROUTES = {
            store: @json(route('eventos-especiales.store')),
            base: @json(url('eventos-especiales')),
        };
        const CSRF_TOKEN = @json(csrf_token());

        let modalidadEvento = 'individual';
        let fechasEspecificas = [];
        let horariosEvento = [];

        function setModalidadEvento(modo) {
            modalidadEvento = modo;
            const botones = {
                individual: document.getElementById('btn-ev-individual'),
                rango: document.getElementById('btn-ev-rango'),
                seleccionadas: document.getElementById('btn-ev-seleccionadas'),
            };

            Object.entries(botones).forEach(([clave, btn]) => {
                btn.className = clave === modo
                    ? 'px-3 py-2 rounded-xl border text-xs font-bold transition bg-indigo-600 text-white border-indigo-600'
                    : 'px-3 py-2 rounded-xl border text-xs font-bold transition bg-white text-gray-700 border-gray-300 hover:bg-gray-50';
            });

            const panelRango = document.getElementById('panel-fechas-rango');
            const grupoFin = document.getElementById('grupo-ev-fecha-fin');
            const panelSel = document.getElementById('panel-fechas-seleccionadas');

            if (modo === 'seleccionadas') {
                panelRango.classList.add('hidden');
                panelSel.classList.remove('hidden');
                renderChipsFechas();
            } else {
                panelRango.classList.remove('hidden');
                panelSel.classList.add('hidden');
                if (modo === 'rango') {
                    grupoFin.classList.remove('hidden');
                } else {
                    grupoFin.classList.add('hidden');
                }
            }
        }

        function agregarFechaEspecifica() {
            const input = document.getElementById('input-agregar-fecha');
            const val = input.value;
            if (!val) {
                return;
            }
            if (!fechasEspecificas.includes(val)) {
                fechasEspecificas.push(val);
                fechasEspecificas.sort();
            }
            input.value = '';
            renderChipsFechas();
        }

        function quitarFechaEspecifica(fecha) {
            fechasEspecificas = fechasEspecificas.filter((f) => f !== fecha);
            renderChipsFechas();
        }

        function renderChipsFechas() {
            const cont = document.getElementById('lista-fechas-chips');
            if (fechasEspecificas.length === 0) {
                cont.innerHTML = '<span class="text-xs text-gray-400">Agrega una o varias fechas individuales para el evento.</span>';
                return;
            }
            cont.innerHTML = fechasEspecificas.map((f) => {
                const [y, m, d] = f.split('-');
                return `<span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-bold bg-indigo-100 text-indigo-800 border border-indigo-200">
                    ${d}/${m}/${y}
                    <button type="button" onclick="quitarFechaEspecifica('${f}')" class="text-indigo-500 hover:text-rose-600 font-black">&times;</button>
                </span>`;
            }).join('');
        }

        function agregarFilaHorario(datos = null) {
            horariosEvento.push({
                id: datos?.id || null,
                hora_inicio: datos?.hora_inicio || '12:30',
                hora_fin: datos?.hora_fin || '13:30',
                etiqueta: datos?.etiqueta || '',
                cupo: datos?.cupo || 80,
            });
            renderFilasHorarios();
        }

        function eliminarFilaHorario(idx) {
            if (horariosEvento.length <= 1) {
                Swal.fire({ icon: 'info', title: 'Mínimo 1 horario', text: 'El evento debe contar con al menos un horario.', confirmButtonColor: '#4f46e5' });
                return;
            }
            horariosEvento.splice(idx, 1);
            renderFilasHorarios();
        }

        function actualizarCampoHorario(idx, campo, valor) {
            if (horariosEvento[idx]) {
                horariosEvento[idx][campo] = campo === 'cupo' ? parseInt(valor || '0', 10) : valor;
            }
        }

        function renderFilasHorarios() {
            const cont = document.getElementById('contenedor-horarios-evento');
            cont.innerHTML = horariosEvento.map((h, idx) => `
                <div class="grid grid-cols-12 gap-2 items-center bg-slate-50 p-2.5 rounded-xl border border-gray-200">
                    <div class="col-span-3">
                        <label class="block text-[10px] font-bold text-gray-500 uppercase">Inicio</label>
                        <input type="time" value="${h.hora_inicio}" required
                               onchange="actualizarCampoHorario(${idx}, 'hora_inicio', this.value)"
                               class="w-full rounded-lg border-gray-300 text-xs py-1.5">
                    </div>
                    <div class="col-span-3">
                        <label class="block text-[10px] font-bold text-gray-500 uppercase">Fin</label>
                        <input type="time" value="${h.hora_fin}" required
                               onchange="actualizarCampoHorario(${idx}, 'hora_fin', this.value)"
                               class="w-full rounded-lg border-gray-300 text-xs py-1.5">
                    </div>
                    <div class="col-span-3">
                        <label class="block text-[10px] font-bold text-gray-500 uppercase">Etiqueta</label>
                        <input type="text" value="${(h.etiqueta || '').replace(/"/g, '&quot;')}" placeholder="Ej. Turno ${idx + 1}"
                               onchange="actualizarCampoHorario(${idx}, 'etiqueta', this.value)"
                               class="w-full rounded-lg border-gray-300 text-xs py-1.5">
                    </div>
                    <div class="col-span-2">
                        <label class="block text-[10px] font-bold text-gray-500 uppercase">Cupo</label>
                        <input type="number" min="1" max="5000" value="${h.cupo}" required
                               onchange="actualizarCampoHorario(${idx}, 'cupo', this.value)"
                               class="w-full rounded-lg border-gray-300 text-xs py-1.5">
                    </div>
                    <div class="col-span-1 text-right pt-4">
                        <button type="button" onclick="eliminarFilaHorario(${idx})"
                                class="text-rose-500 hover:text-rose-700 font-black text-base px-1" title="Quitar horario">&times;</button>
                    </div>
                </div>
            `).join('');
        }

        function abrirModalCrearEvento() {
            const todayIso = new Date().toISOString().split('T')[0];
            document.getElementById('evento-id').value = '';
            document.getElementById('modal-evento-titulo').textContent = 'Registrar Evento Especial';
            document.getElementById('input-evento-nombre').value = '';
            document.getElementById('input-evento-descripcion').value = '';
            document.getElementById('input-ev-fecha-inicio').value = todayIso;
            document.getElementById('input-ev-fecha-fin').value = todayIso;
            document.getElementById('input-hora-apertura').value = '08:00';
            document.getElementById('input-hora-cierre').value = '20:00';
            fechasEspecificas = [];

            // 3 horarios base de ejemplo estilo Evento Interno
            horariosEvento = [
                { id: null, hora_inicio: '12:30', hora_fin: '13:30', etiqueta: 'Horario 1', cupo: 80 },
                { id: null, hora_inicio: '13:45', hora_fin: '14:45', etiqueta: 'Horario 2', cupo: 80 },
                { id: null, hora_inicio: '15:00', hora_fin: '16:00', etiqueta: 'Horario 3', cupo: 80 },
            ];
            renderFilasHorarios();
            setModalidadEvento('individual');
            document.getElementById('modal-evento-especial').classList.remove('hidden');
        }

        function abrirModalEditarEvento(ev) {
            document.getElementById('evento-id').value = ev.id;
            document.getElementById('modal-evento-titulo').textContent = 'Editar Evento Especial';
            document.getElementById('input-evento-nombre').value = ev.nombre || '';
            document.getElementById('input-evento-descripcion').value = ev.descripcion || '';
            document.getElementById('input-ev-fecha-inicio').value = ev.fecha_inicio;
            document.getElementById('input-ev-fecha-fin').value = ev.fecha_fin;
            document.getElementById('input-hora-apertura').value = ev.hora_apertura_reservas || '08:00';
            document.getElementById('input-hora-cierre').value = ev.hora_cierre_reservas || '20:00';

            const lista = Array.isArray(ev.fechas_lista) ? ev.fechas_lista : [];
            fechasEspecificas = [...lista];

            // Determinar si es 1 día, rango continuo o fechas específicas discontinuas
            if (lista.length <= 1 && ev.fecha_inicio === ev.fecha_fin) {
                setModalidadEvento('individual');
            } else {
                const diasDiff = Math.round((new Date(ev.fecha_fin) - new Date(ev.fecha_inicio)) / 86400000) + 1;
                setModalidadEvento(diasDiff === lista.length ? 'rango' : 'seleccionadas');
            }

            horariosEvento = (ev.horarios && ev.horarios.length > 0)
                ? ev.horarios.map((h) => ({ ...h }))
                : [{ id: null, hora_inicio: '12:30', hora_fin: '13:30', etiqueta: 'Horario 1', cupo: 80 }];
            renderFilasHorarios();
            document.getElementById('modal-evento-especial').classList.remove('hidden');
        }

        function cerrarModalEvento() {
            document.getElementById('modal-evento-especial').classList.add('hidden');
        }

        async function guardarEventoEspecial(event) {
            event.preventDefault();
            const id = document.getElementById('evento-id').value;
            const isEdit = Boolean(id);

            const body = {
                nombre: document.getElementById('input-evento-nombre').value,
                descripcion: document.getElementById('input-evento-descripcion').value,
                modalidad: modalidadEvento,
                fecha_inicio: document.getElementById('input-ev-fecha-inicio').value,
                fecha_fin: modalidadEvento === 'rango'
                    ? document.getElementById('input-ev-fecha-fin').value
                    : document.getElementById('input-ev-fecha-inicio').value,
                fechas_especificas: modalidadEvento === 'seleccionadas' ? fechasEspecificas : null,
                hora_apertura_reservas: document.getElementById('input-hora-apertura').value,
                hora_cierre_reservas: document.getElementById('input-hora-cierre').value,
                horarios: horariosEvento,
            };

            try {
                const response = await fetch(isEdit ? `${EVENTOS_ROUTES.base}/${id}` : EVENTOS_ROUTES.store, {
                    method: isEdit ? 'PUT' : 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': CSRF_TOKEN,
                    },
                    body: JSON.stringify(body),
                });

                const data = await response.json();
                if (!response.ok) {
                    const err = data.message || Object.values(data.errors || {})?.[0]?.[0] || 'Revisa los datos ingresados.';
                    Swal.fire({ icon: 'error', title: 'Validación', text: err, confirmButtonColor: '#4f46e5' });
                    return;
                }

                cerrarModalEvento();
                await Swal.fire({
                    icon: 'success',
                    title: isEdit ? 'Evento actualizado' : 'Evento registrado',
                    text: data.message,
                    timer: 1900,
                    showConfirmButton: false,
                });
                window.location.reload();
            } catch (e) {
                Swal.fire({ icon: 'error', title: 'Error', text: 'Fallo de comunicación con el servidor.', confirmButtonColor: '#4f46e5' });
            }
        }

        async function alternarHabilitadoEvento(id, habilitar) {
            try {
                const response = await fetch(`${EVENTOS_ROUTES.base}/${id}/habilitar`, {
                    method: 'PATCH',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': CSRF_TOKEN,
                    },
                    body: JSON.stringify({ habilitado: habilitar }),
                });

                const data = await response.json();
                if (!response.ok) {
                    Swal.fire({ icon: 'error', title: 'No permitido', text: data.message || 'No se pudo actualizar.', confirmButtonColor: '#4f46e5' });
                    return;
                }

                await Swal.fire({
                    icon: 'success',
                    title: habilitar ? 'Reservas Habilitadas' : 'Reservas Deshabilitadas',
                    text: data.message,
                    timer: 1500,
                    showConfirmButton: false,
                });
                window.location.reload();
            } catch (e) {
                Swal.fire({ icon: 'error', title: 'Error', text: 'Fallo de comunicación con el servidor.', confirmButtonColor: '#4f46e5' });
            }
        }

        async function cambiarEstatusEvento(id, nuevoEstatus) {
            const esCancelar = nuevoEstatus === 'cancelado';
            const confirmacion = await Swal.fire({
                icon: 'warning',
                title: esCancelar ? '¿Cancelar evento especial?' : '¿Reactivar evento especial?',
                text: esCancelar
                    ? 'Se cerrarán sus reservaciones sin modificar el calendario ordinario.'
                    : 'El evento volverá a estar activo (deberás habilitarlo para recibir reservas).',
                showCancelButton: true,
                confirmButtonText: esCancelar ? 'Sí, cancelar' : 'Sí, reactivar',
                cancelButtonText: 'Volver',
                confirmButtonColor: esCancelar ? '#e11d48' : '#059669',
            });

            if (!confirmacion.isConfirmed) {
                return;
            }

            const response = await fetch(`${EVENTOS_ROUTES.base}/${id}/status`, {
                method: 'PATCH',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': CSRF_TOKEN,
                },
                body: JSON.stringify({ estatus: nuevoEstatus }),
            });

            const data = await response.json();
            if (!response.ok) {
                Swal.fire({ icon: 'error', title: 'No permitido', text: data.message || 'No se pudo cambiar el estatus.', confirmButtonColor: '#4f46e5' });
                return;
            }

            await Swal.fire({ icon: 'success', title: 'Actualizado', text: data.message, timer: 1500, showConfirmButton: false });
            window.location.reload();
        }
    </script>
</x-app-layout>

