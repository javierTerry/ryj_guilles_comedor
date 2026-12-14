<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div>
                <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                    {{ __('Calendario de Días Inhábiles') }}
                </h2>
                <p class="text-xs sm:text-sm text-gray-500 mt-1">
                    Administra días festivos, cierres, suspensiones y periodos sin servicio. Las fechas activas se
                    excluyen de reservas, gráficas, reportes y promedios.
                </p>
            </div>
            <div>
                <button type="button" id="btn-nuevo-dia-inhabil" data-testid="btn-nuevo-dia-inhabil"
                    onclick="abrirModalCrearDiaInhabil()"
                    class="inline-flex items-center gap-2 px-4 py-2.5 bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-semibold rounded-xl shadow-sm hover:shadow transition duration-150">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                    </svg>
                    Registrar Fecha Inhábil
                </button>
            </div>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="w-full max-w-[95%] lg:max-w-[90%] mx-auto px-4 sm:px-6 lg:px-8 space-y-6">

            <!-- CALENDARIO ADMINISTRABLE MENSUAL -->
            @php
                $agendaMes = collect($calendarDays)
                    ->filter(fn($c) => $c['inMonth'] && !empty($c['registro']))
                    ->pluck('registro')
                    ->unique('id')
                    ->values();
                $conteoPorTipo = $agendaMes->countBy('tipo');
            @endphp
            <div x-data="{
                    filtroTipo: 'todos',
                    conteos: {{ json_encode([
                        'todos' => $agendaMes->count(),
                        'festivo' => (int) ($conteoPorTipo['festivo'] ?? 0),
                        'cierre' => (int) ($conteoPorTipo['cierre'] ?? 0),
                        'suspension' => (int) ($conteoPorTipo['suspension'] ?? 0),
                        'sin_servicio' => (int) ($conteoPorTipo['sin_servicio'] ?? 0),
                    ]) }},
                    toggleTipo(tipo) {
                        this.filtroTipo = (this.filtroTipo === tipo) ? 'todos' : tipo;
                    },
                    get totalVisibles() {
                        return this.conteos[this.filtroTipo] ?? 0;
                    }
                 }"
                 class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden"
                 data-testid="calendario-dias-inhabiles">
                <div
                    class="p-5 sm:p-6 border-b border-gray-100 flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
                    <div class="flex items-center gap-3">
                        <a href="{{ route('dias-inhabiles.index', ['mes' => $mesAnterior]) }}"
                            data-testid="btn-mes-anterior"
                            class="p-2 rounded-lg border border-gray-200 hover:bg-gray-50 text-gray-600 transition"
                            title="Mes anterior">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M15 19l-7-7 7-7" />
                            </svg>
                        </a>
                        <h3 class="text-lg font-bold text-gray-800 capitalize min-w-[180px] text-center"
                            data-testid="titulo-mes-calendario">
                            {{ $mesTitulo }}
                        </h3>
                        <a href="{{ route('dias-inhabiles.index', ['mes' => $mesSiguiente]) }}"
                            data-testid="btn-mes-siguiente"
                            class="p-2 rounded-lg border border-gray-200 hover:bg-gray-50 text-gray-600 transition"
                            title="Mes siguiente">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M9 5l7 7-7 7" />
                            </svg>
                        </a>
                        <a href="{{ route('dias-inhabiles.index') }}"
                            class="ml-1 px-3 py-1.5 text-xs font-semibold rounded-lg bg-gray-100 hover:bg-gray-200 text-gray-700 transition">
                            Hoy
                        </a>
                    </div>

                    <!-- Filtros rápidos por Tipo (filtran únicamente #agenda-mes) -->
                    <div class="flex flex-wrap items-center gap-2 text-xs font-semibold" data-testid="filtros-agenda-mes">
                        <button type="button"
                            @click="filtroTipo = 'todos'"
                            data-testid="filtro-agenda-todos"
                            :class="filtroTipo === 'todos' ? 'bg-indigo-600 text-white border-indigo-600 shadow-xs' : 'bg-white text-gray-600 border-gray-200 hover:bg-gray-50'"
                            class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full border transition cursor-pointer">
                            Todos
                        </button>
                        <button type="button"
                            @click="toggleTipo('festivo')"
                            data-testid="filtro-agenda-festivo"
                            :class="filtroTipo === 'festivo' ? 'ring-2 ring-rose-500 ring-offset-1 bg-rose-100 text-rose-800 border-rose-300' : (filtroTipo !== 'todos' ? 'opacity-60 hover:opacity-100 bg-rose-50 text-rose-700 border-rose-200' : 'bg-rose-50 text-rose-700 border-rose-200 hover:bg-rose-100')"
                            class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full border transition cursor-pointer">
                            <span class="w-2 h-2 rounded-full bg-rose-500"></span> Día Festivo
                        </button>
                        <button type="button"
                            @click="toggleTipo('cierre')"
                            data-testid="filtro-agenda-cierre"
                            :class="filtroTipo === 'cierre' ? 'ring-2 ring-amber-500 ring-offset-1 bg-amber-100 text-amber-900 border-amber-300' : (filtroTipo !== 'todos' ? 'opacity-60 hover:opacity-100 bg-amber-50 text-amber-800 border-amber-200' : 'bg-amber-50 text-amber-800 border-amber-200 hover:bg-amber-100')"
                            class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full border transition cursor-pointer">
                            <span class="w-2 h-2 rounded-full bg-amber-500"></span> Cierre
                        </button>
                        <button type="button"
                            @click="toggleTipo('suspension')"
                            data-testid="filtro-agenda-suspension"
                            :class="filtroTipo === 'suspension' ? 'ring-2 ring-purple-500 ring-offset-1 bg-purple-100 text-purple-800 border-purple-300' : (filtroTipo !== 'todos' ? 'opacity-60 hover:opacity-100 bg-purple-50 text-purple-700 border-purple-200' : 'bg-purple-50 text-purple-700 border-purple-200 hover:bg-purple-100')"
                            class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full border transition cursor-pointer">
                            <span class="w-2 h-2 rounded-full bg-purple-500"></span> Suspensión
                        </button>
                        <button type="button"
                            @click="toggleTipo('sin_servicio')"
                            data-testid="filtro-agenda-sin_servicio"
                            :class="filtroTipo === 'sin_servicio' ? 'ring-2 ring-slate-500 ring-offset-1 bg-slate-200 text-slate-900 border-slate-400' : (filtroTipo !== 'todos' ? 'opacity-60 hover:opacity-100 bg-slate-100 text-slate-700 border-slate-300' : 'bg-slate-100 text-slate-700 border-slate-300 hover:bg-slate-200')"
                            class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full border transition cursor-pointer">
                            <span class="w-2 h-2 rounded-full bg-slate-500"></span> Sin Servicio
                        </button>
                    </div>
                </div>

                <!-- Agenda del Mes (3 burbujas por fila con Flexbox responsivo) -->
                <div id="grilla-agenda" class="p-4 sm:p-5">
                    <div id="agenda-mes" class="w-full bg-slate-50/60 rounded-xl border border-gray-200 p-4">
                        <div class="flex items-center justify-between mb-3">
                            <h4 class="text-xs font-bold text-gray-600 uppercase tracking-wider">
                                Agenda de Días Inhábiles ({{ $mesTitulo }})
                            </h4>
                            <span
                                class="text-xs font-bold px-2 py-0.5 rounded-full bg-indigo-50 text-indigo-700 border border-indigo-200"
                                x-text="totalVisibles + (totalVisibles === 1 ? ' registro' : ' registros')">
                                {{ $agendaMes->count() }} {{ $agendaMes->count() === 1 ? 'registro' : 'registros' }}
                            </span>
                        </div>

                        <div class="flex flex-wrap gap-3 max-h-[280px] overflow-y-auto pr-1">
                            @forelse($agendaMes as $item)
                                @php
                                    $itemIndividual = $item->fecha_inicio->equalTo($item->fecha_fin);
                                    $itemRango = $itemIndividual
                                        ? $item->fecha_inicio->format('d/m/Y')
                                        : $item->fecha_inicio->format('d/m/Y') . ' - ' . $item->fecha_fin->format('d/m/Y');
                                    $itemBadge = [
                                        'festivo' => 'bg-rose-100 text-rose-800 border-rose-200',
                                        'cierre' => 'bg-amber-100 text-amber-800 border-amber-200',
                                        'suspension' => 'bg-purple-100 text-purple-800 border-purple-200',
                                        'sin_servicio' => 'bg-slate-200 text-slate-800 border-slate-300',
                                    ][$item->tipo] ?? 'bg-gray-100 text-gray-700 border-gray-200';
                                @endphp
                                <div x-show="filtroTipo === 'todos' || filtroTipo === '{{ $item->tipo }}'"
                                    data-tipo="{{ $item->tipo }}"
                                    class="w-full md:w-[calc(50%-0.375rem)] lg:w-[calc(33.333%-0.5rem)] flex items-center justify-between gap-2.5 bg-white px-3.5 py-2.5 rounded-xl border border-gray-200 shadow-2xs min-w-0">
                                    <div class="min-w-0 flex-1">
                                        <div class="flex items-center gap-1.5 flex-wrap">
                                            <span class="text-xs font-bold text-gray-900">{{ $itemRango }}</span>
                                            <span
                                                class="px-2 py-0.5 rounded-full text-[10px] font-bold border {{ $itemBadge }}">
                                                {{ $item->tipo_label }}
                                            </span>
                                            <span class="text-[11px] text-gray-400 font-medium">
                                                ({{ $item->cantidad_dias }}
                                                {{ $item->cantidad_dias === 1 ? 'día' : 'días' }})
                                            </span>
                                        </div>
                                        <p class="text-xs text-gray-600 truncate mt-0.5" title="{{ $item->motivo }}">{{ $item->motivo }}</p>
                                    </div>
                                    <button type="button" onclick="abrirModalEditarDiaInhabil({{ json_encode([
                                        'id' => $item->id,
                                        'fecha_inicio' => $item->fecha_inicio->format('Y-m-d'),
                                        'fecha_fin' => $item->fecha_fin->format('Y-m-d'),
                                        'tipo' => $item->tipo,
                                        'motivo' => $item->motivo,
                                    ]) }})"
                                        class="shrink-0 px-2.5 py-1 text-xs font-semibold rounded-lg bg-indigo-50 text-indigo-700 hover:bg-indigo-100 border border-indigo-200 transition">
                                        Editar
                                    </button>
                                </div>
                            @empty
                                <div
                                    class="w-full py-8 text-center text-xs text-gray-400 bg-white rounded-xl border border-dashed border-gray-200">
                                    No hay días inhábiles registrados en {{ $mesTitulo }}.
                                </div>
                            @endforelse

                            @if($agendaMes->isNotEmpty())
                                <div x-show="totalVisibles === 0" style="display: none;"
                                     class="w-full py-6 text-center text-xs text-gray-400 bg-white rounded-xl border border-dashed border-gray-200">
                                    No hay registros de este tipo en {{ $mesTitulo }}.
                                </div>
                            @endif
                        </div>
                    </div>
                </div>
            </div>

            <!-- TABLA HISTÓRICA Y ADMINISTRACIÓN DE FECHAS INHÁBILES -->
            <div id="tabla-fechas" class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden">
                <div
                    class="p-6 border-b border-gray-100 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                    <div>
                        <h3 class="text-lg font-bold text-gray-800">
                            Fechas y Periodos Inhábiles Registrados
                        </h3>
                        <p class="text-xs text-gray-500 mt-0.5">
                            Haz clic en Editar para modificar fechas/motivo o en Cancelar para rehabilitar el servicio
                            en esas fechas.
                        </p>
                    </div>
                </div>

                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200 text-left text-sm"
                        data-testid="tabla-dias-inhabiles">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-6 py-3.5 font-semibold text-gray-700 uppercase tracking-wider text-xs">
                                    Fecha / Periodo</th>
                                <th class="px-6 py-3.5 font-semibold text-gray-700 uppercase tracking-wider text-xs">
                                    Tipo</th>
                                <th class="px-6 py-3.5 font-semibold text-gray-700 uppercase tracking-wider text-xs">
                                    Motivo</th>
                                <th class="px-6 py-3.5 font-semibold text-gray-700 uppercase tracking-wider text-xs">
                                    Estatus</th>
                                <th class="px-6 py-3.5 font-semibold text-gray-700 uppercase tracking-wider text-xs">
                                    Registrado por</th>
                                <th
                                    class="px-6 py-3.5 font-semibold text-gray-700 uppercase tracking-wider text-xs text-right">
                                    Acciones</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 bg-white">
                            @forelse($registros as $reg)
                                                        @php
                                                            $esIndividual = $reg->fecha_inicio->equalTo($reg->fecha_fin);
                                                            $rangoTexto = $esIndividual
                                                                ? $reg->fecha_inicio->format('d/m/Y')
                                                                : $reg->fecha_inicio->format('d/m/Y') . ' - ' . $reg->fecha_fin->format('d/m/Y');

                                                            $tipoChip = [
                                                                'festivo' => 'bg-rose-50 text-rose-700 border-rose-200',
                                                                'cierre' => 'bg-amber-50 text-amber-800 border-amber-200',
                                                                'suspension' => 'bg-purple-50 text-purple-700 border-purple-200',
                                                                'sin_servicio' => 'bg-slate-100 text-slate-700 border-slate-300',
                                                            ][$reg->tipo] ?? 'bg-gray-100 text-gray-700 border-gray-200';
                                                        @endphp
                                                        <tr class="hover:bg-gray-50/70 transition" data-testid="fila-dia-inhabil-{{ $reg->id }}">
                                                            <td class="px-6 py-4 whitespace-nowrap">
                                                                <div class="font-bold text-gray-900">{{ $rangoTexto }}</div>
                                                                <div class="text-xs text-gray-500">
                                                                    {{ $reg->cantidad_dias }} {{ $reg->cantidad_dias === 1 ? 'día' : 'días' }}
                                                                </div>
                                                            </td>
                                                            <td class="px-6 py-4 whitespace-nowrap">
                                                                <span
                                                                    class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold border {{ $tipoChip }}">
                                                                    {{ $reg->tipo_label }}
                                                                </span>
                                                            </td>
                                                            <td class="px-6 py-4 text-gray-700 max-w-xs">
                                                                {{ $reg->motivo }}
                                                            </td>
                                                            <td class="px-6 py-4 whitespace-nowrap">
                                                                @if($reg->isActivo())
                                                                    <span data-testid="badge-estatus-{{ $reg->id }}"
                                                                        class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                                                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                                                                        Activo
                                                                    </span>
                                                                @else
                                                                    <span data-testid="badge-estatus-{{ $reg->id }}"
                                                                        class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-semibold bg-rose-50 text-rose-700 border border-rose-200">
                                                                        <span class="w-1.5 h-1.5 rounded-full bg-rose-500"></span>
                                                                        Cancelado
                                                                    </span>
                                                                @endif
                                                            </td>
                                                            <td class="px-6 py-4 whitespace-nowrap text-xs text-gray-600">
                                                                {{ $reg->createdBy?->name ?? 'Sistema' }}
                                                            </td>
                                                            <td class="px-6 py-4 whitespace-nowrap text-right space-x-2">
                                                                <button type="button" data-testid="btn-editar-dia-{{ $reg->id }}" onclick="abrirModalEditarDiaInhabil({{ json_encode([
                                    'id' => $reg->id,
                                    'fecha_inicio' => $reg->fecha_inicio->format('Y-m-d'),
                                    'fecha_fin' => $reg->fecha_fin->format('Y-m-d'),
                                    'tipo' => $reg->tipo,
                                    'motivo' => $reg->motivo,
                                ]) }})"
                                                                    class="inline-flex items-center px-3 py-1.5 text-xs font-semibold rounded-lg bg-indigo-50 text-indigo-700 hover:bg-indigo-100 border border-indigo-200 transition">
                                                                    Editar
                                                                </button>

                                                                @if($reg->isActivo())
                                                                    <button type="button" data-testid="btn-cancelar-dia-{{ $reg->id }}"
                                                                        onclick="cambiarEstatusDiaInhabil({{ $reg->id }}, 'cancelado')"
                                                                        class="inline-flex items-center px-3 py-1.5 text-xs font-semibold rounded-lg bg-rose-50 text-rose-700 hover:bg-rose-100 border border-rose-200 transition">
                                                                        Cancelar
                                                                    </button>
                                                                @else
                                                                    <button type="button" data-testid="btn-reactivar-dia-{{ $reg->id }}"
                                                                        onclick="cambiarEstatusDiaInhabil({{ $reg->id }}, 'activo')"
                                                                        class="inline-flex items-center px-3 py-1.5 text-xs font-semibold rounded-lg bg-emerald-50 text-emerald-700 hover:bg-emerald-100 border border-emerald-200 transition">
                                                                        Reactivar
                                                                    </button>
                                                                @endif
                                                            </td>
                                                        </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="px-6 py-10 text-center text-gray-500 text-sm">
                                        No hay días inhábiles registrados todavía.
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

    <!-- MODAL CREAR / EDITAR DÍA INHÁBIL -->
    <div id="modal-dia-inhabil" data-testid="modal-dia-inhabil"
        class="fixed inset-0 z-50 hidden overflow-y-auto bg-slate-900/50 backdrop-blur-xs flex items-center justify-center p-4">
        <div class="bg-white rounded-2xl shadow-xl border border-gray-100 w-full max-w-lg overflow-hidden">
            <div class="px-6 py-4 border-b border-gray-100 flex items-center justify-between">
                <h3 id="modal-dia-titulo" data-testid="modal-dia-titulo" class="text-lg font-bold text-gray-800">
                    Registrar Fecha Inhábil
                </h3>
                <button type="button" onclick="cerrarModalDiaInhabil()" class="text-gray-400 hover:text-gray-600 p-1">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>

            <form id="form-dia-inhabil" onsubmit="guardarDiaInhabil(event)" class="p-6 space-y-4">
                <input type="hidden" id="dia-inhabil-id" value="">

                <!-- Modo: Individual vs Consecutivo -->
                <div>
                    <label
                        class="block text-xs font-semibold text-gray-500 uppercase tracking-wider mb-2">Modalidad</label>
                    <div class="grid grid-cols-2 gap-2">
                        <button type="button" id="btn-modo-individual" data-testid="btn-modo-individual"
                            onclick="setModoFecha('individual')"
                            class="px-3 py-2 rounded-xl border text-xs font-bold transition bg-indigo-600 text-white border-indigo-600">
                            Fecha Individual
                        </button>
                        <button type="button" id="btn-modo-rango" data-testid="btn-modo-rango"
                            onclick="setModoFecha('rango')"
                            class="px-3 py-2 rounded-xl border text-xs font-bold transition bg-white text-gray-700 border-gray-300 hover:bg-gray-50">
                            Periodo Consecutivo
                        </button>
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label for="input-fecha-inicio" class="block text-sm font-semibold text-gray-700 mb-1">
                            Fecha de inicio
                        </label>
                        <input type="date" id="input-fecha-inicio" data-testid="input-fecha-inicio" required
                            onchange="sincronizarFechaFin()"
                            class="w-full rounded-xl border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 text-sm">
                    </div>

                    <div id="grupo-fecha-fin" class="hidden">
                        <label for="input-fecha-fin" class="block text-sm font-semibold text-gray-700 mb-1">
                            Fecha de fin
                        </label>
                        <input type="date" id="input-fecha-fin" data-testid="input-fecha-fin"
                            class="w-full rounded-xl border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 text-sm">
                    </div>
                </div>

                <div>
                    <label for="select-tipo" class="block text-sm font-semibold text-gray-700 mb-1">
                        Tipo de evento
                    </label>
                    <select id="select-tipo" data-testid="select-tipo" required
                        class="w-full rounded-xl border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 text-sm">
                        @foreach($tipos as $clave => $etiqueta)
                            <option value="{{ $clave }}">{{ $etiqueta }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="input-motivo" class="block text-sm font-semibold text-gray-700 mb-1">
                        Motivo / Descripción
                    </label>
                    <input type="text" id="input-motivo" data-testid="input-motivo" maxlength="255" required
                        placeholder="Ej. Día festivo oficial, mantenimiento de cocina..."
                        class="w-full rounded-xl border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 text-sm">
                </div>

                <div class="pt-3 border-t border-gray-100 flex justify-end gap-2">
                    <button type="button" onclick="cerrarModalDiaInhabil()" data-testid="btn-cerrar-modal"
                        class="px-4 py-2 rounded-xl border border-gray-300 text-gray-700 text-sm font-semibold hover:bg-gray-50 transition">
                        Cerrar
                    </button>
                    <button type="submit" id="btn-guardar-dia-inhabil" data-testid="btn-guardar-dia-inhabil"
                        class="px-5 py-2 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-semibold shadow-sm transition">
                        Guardar
                    </button>
                </div>
            </form>
        </div>
    </div>

    <script>
        const DIAS_INHABILES_ROUTES = {
            store: @json(route('dias-inhabiles.store')),
            updateBase: @json(url('dias-inhabiles')),
        };
        const CSRF_TOKEN = @json(csrf_token());
        let modoActual = 'individual';

        function setModoFecha(modo) {
            modoActual = modo;
            const btnInd = document.getElementById('btn-modo-individual');
            const btnRango = document.getElementById('btn-modo-rango');
            const grupoFin = document.getElementById('grupo-fecha-fin');
            const inputInicio = document.getElementById('input-fecha-inicio');
            const inputFin = document.getElementById('input-fecha-fin');

            if (modo === 'rango') {
                btnRango.className = 'px-3 py-2 rounded-xl border text-xs font-bold transition bg-indigo-600 text-white border-indigo-600';
                btnInd.className = 'px-3 py-2 rounded-xl border text-xs font-bold transition bg-white text-gray-700 border-gray-300 hover:bg-gray-50';
                grupoFin.classList.remove('hidden');
                inputFin.required = true;
                if (!inputFin.value && inputInicio.value) {
                    inputFin.value = inputInicio.value;
                }
            } else {
                btnInd.className = 'px-3 py-2 rounded-xl border text-xs font-bold transition bg-indigo-600 text-white border-indigo-600';
                btnRango.className = 'px-3 py-2 rounded-xl border text-xs font-bold transition bg-white text-gray-700 border-gray-300 hover:bg-gray-50';
                grupoFin.classList.add('hidden');
                inputFin.required = false;
                inputFin.value = inputInicio.value;
            }
        }

        function sincronizarFechaFin() {
            if (modoActual === 'individual') {
                document.getElementById('input-fecha-fin').value = document.getElementById('input-fecha-inicio').value;
            }
        }

        function abrirModalCrearDiaInhabil(fechaPreseleccionada = '') {
            document.getElementById('dia-inhabil-id').value = '';
            document.getElementById('modal-dia-titulo').textContent = 'Registrar Fecha Inhábil';
            document.getElementById('input-fecha-inicio').value = fechaPreseleccionada;
            document.getElementById('input-fecha-fin').value = fechaPreseleccionada;
            document.getElementById('select-tipo').value = 'festivo';
            document.getElementById('input-motivo').value = '';
            setModoFecha('individual');
            document.getElementById('modal-dia-inhabil').classList.remove('hidden');
        }

        function abrirModalEditarDiaInhabil(registro) {
            document.getElementById('dia-inhabil-id').value = registro.id;
            document.getElementById('modal-dia-titulo').textContent = 'Editar Fecha Inhábil';
            document.getElementById('input-fecha-inicio').value = registro.fecha_inicio;
            document.getElementById('input-fecha-fin').value = registro.fecha_fin;
            document.getElementById('select-tipo').value = registro.tipo;
            document.getElementById('input-motivo').value = registro.motivo;
            setModoFecha(registro.fecha_inicio === registro.fecha_fin ? 'individual' : 'rango');
            document.getElementById('modal-dia-inhabil').classList.remove('hidden');
        }

        function cerrarModalDiaInhabil() {
            document.getElementById('modal-dia-inhabil').classList.add('hidden');
        }

        async function guardarDiaInhabil(event) {
            event.preventDefault();

            const id = document.getElementById('dia-inhabil-id').value;
            const fechaInicio = document.getElementById('input-fecha-inicio').value;
            const fechaFin = modoActual === 'rango'
                ? document.getElementById('input-fecha-fin').value
                : fechaInicio;
            const tipo = document.getElementById('select-tipo').value;
            const motivo = document.getElementById('input-motivo').value;

            const isEdit = Boolean(id);
            const url = isEdit
                ? `${DIAS_INHABILES_ROUTES.updateBase}/${id}`
                : DIAS_INHABILES_ROUTES.store;
            const method = isEdit ? 'PUT' : 'POST';

            try {
                const response = await fetch(url, {
                    method,
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': CSRF_TOKEN,
                    },
                    body: JSON.stringify({
                        fecha_inicio: fechaInicio,
                        fecha_fin: fechaFin,
                        tipo,
                        motivo,
                    }),
                });

                const contentType = response.headers.get('content-type') || '';
                const data = contentType.includes('application/json') ? await response.json() : {};

                if (!response.ok) {
                    const msg = data.message || Object.values(data.errors || {})?.[0]?.[0] || 'No se pudo guardar el registro.';
                    Swal.fire({ icon: 'error', title: 'Error de validación', text: msg, confirmButtonColor: '#4f46e5' });
                    return;
                }

                cerrarModalDiaInhabil();
                await Swal.fire({
                    icon: 'success',
                    title: isEdit ? 'Registro actualizado' : 'Fecha registrada',
                    text: data.message || 'Operación realizada con éxito.',
                    confirmButtonColor: '#4f46e5',
                    timer: 1800,
                    showConfirmButton: false,
                });
                window.location.reload();
            } catch (error) {
                Swal.fire({ icon: 'error', title: 'Error', text: 'Ocurrió un problema de conexión.', confirmButtonColor: '#4f46e5' });
            }
        }

        async function cambiarEstatusDiaInhabil(id, nuevoEstatus) {
            const esCancelar = nuevoEstatus === 'cancelado';
            const confirmacion = await Swal.fire({
                icon: 'warning',
                title: esCancelar ? '¿Cancelar fecha inhábil?' : '¿Reactivar fecha inhábil?',
                text: esCancelar
                    ? 'Las fechas volverán a considerarse hábiles para reservas y cálculos.'
                    : 'Las fechas volverán a bloquearse para reservas y excluirse de cálculos.',
                showCancelButton: true,
                confirmButtonText: esCancelar ? 'Sí, cancelar' : 'Sí, reactivar',
                cancelButtonText: 'Volver',
                confirmButtonColor: esCancelar ? '#e11d48' : '#059669',
            });

            if (!confirmacion.isConfirmed) {
                return;
            }

            try {
                const response = await fetch(`${DIAS_INHABILES_ROUTES.updateBase}/${id}/status`, {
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

                await Swal.fire({
                    icon: 'success',
                    title: 'Estatus actualizado',
                    text: data.message,
                    timer: 1500,
                    showConfirmButton: false,
                });
                window.location.reload();
            } catch (error) {
                Swal.fire({ icon: 'error', title: 'Error', text: 'Ocurrió un problema de conexión.', confirmButtonColor: '#4f46e5' });
            }
        }
    </script>
</x-app-layout>