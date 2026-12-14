<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('Reservación de Eventos Especiales') }}
        </h2>
    </x-slot>

    <div class="py-8">
        <div class="w-full max-w-[95%] lg:max-w-[90%] mx-auto px-4 sm:px-6 lg:px-8">

            <!-- SUBMENÚ DE NAVEGACIÓN DE RESERVACIONES -->
            <div class="flex flex-wrap items-center gap-2 border-b border-gray-200 mb-6 pb-2">
                <a href="{{ route('reservaciones.create') }}"
                    data-testid="tab-reservar"
                    class="px-4 py-2 text-sm font-semibold rounded-lg transition duration-150 {{ request()->routeIs('reservaciones.create') ? 'bg-indigo-600 text-white shadow-sm' : 'text-gray-600 hover:text-gray-900 hover:bg-gray-100' }}">
                    <span class="flex items-center gap-2">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                        </svg>
                        Reservar
                    </span>
                </a>
                <a href="{{ route('reservaciones.cancel_view') }}"
                    data-testid="tab-cancelar"
                    class="px-4 py-2 text-sm font-semibold rounded-lg transition duration-150 {{ request()->routeIs('reservaciones.cancel_view') ? 'bg-indigo-600 text-white shadow-sm' : 'text-gray-600 hover:text-gray-900 hover:bg-gray-100' }}">
                    <span class="flex items-center gap-2">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M10 14l2-2m0 0l2-2m-2 2l-2-2m2 2l2 2m7-2a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                        Cancelar
                    </span>
                </a>
                <a href="{{ route('reservaciones.eventos.create') }}"
                    data-testid="tab-eventos-especiales"
                    class="px-4 py-2 text-sm font-semibold rounded-lg transition duration-150 {{ request()->routeIs('reservaciones.eventos.*') ? 'bg-indigo-600 text-white shadow-sm' : 'text-gray-600 hover:text-gray-900 hover:bg-gray-100' }}">
                    <span class="flex items-center gap-2">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M5 3v4M3 5h4M6 17v4m-2-2h4m5-16l2.286 6.857L21 12l-5.714 2.143L13 21l-2.286-6.857L5 12l5.714-2.143L13 3z" />
                        </svg>
                        Eventos Especiales
                    </span>
                </a>
                @can('manage-free-bookings')
                <a href="{{ route('reservas.libres.index') }}"
                    data-testid="tab-reserva-libre"
                    class="px-4 py-2 text-sm font-semibold rounded-lg transition duration-150 {{ request()->routeIs('reservas.libres.*') ? 'bg-indigo-600 text-white shadow-sm' : 'text-gray-600 hover:text-gray-900 hover:bg-gray-100' }}">
                    <span class="flex items-center gap-2">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                        Reserva Libre
                    </span>
                </a>
                @endcan
            </div>

            @if($eventosDisponibles->isEmpty() || !$eventoSeleccionado)
                <!-- SIN EVENTOS ESPECIALES HABILITADOS -->
                <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-8 sm:p-12 text-center max-w-2xl mx-auto">
                    <div class="w-16 h-16 rounded-2xl bg-indigo-50 text-indigo-600 flex items-center justify-center mx-auto mb-4">
                        <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M5 3v4M3 5h4M6 17v4m-2-2h4m5-16l2.286 6.857L21 12l-5.714 2.143L13 21l-2.286-6.857L5 12l5.714-2.143L13 3z" />
                        </svg>
                    </div>
                    <h3 class="text-xl font-bold text-gray-800 mb-2">
                        No hay Eventos Especiales habilitados actualmente
                    </h3>
                    <p class="text-sm text-gray-500 mb-6">
                        En este momento el comedor opera bajo el horario ordinario. Cuando administración habilite un evento especial, sus fechas y horarios aparecerán aquí.
                    </p>
                    <a href="{{ route('reservaciones.create') }}"
                       class="inline-flex items-center gap-2 px-5 py-2.5 bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-semibold rounded-xl shadow-sm transition">
                        Ir a Reservación Ordinaria
                    </a>
                </div>
            @else
                <div class="grid grid-cols-1 md:grid-cols-12 gap-6 lg:gap-8 items-stretch">

                    <!-- FORMULARIO DE RESERVACIÓN DE EVENTO ESPECIAL -->
                    <div class="md:col-span-6 w-full bg-white p-6 sm:p-8 rounded-2xl shadow-sm border border-gray-100 flex flex-col justify-start">
                        <div class="flex items-center justify-between gap-2 mb-4">
                            <h2 class="text-2xl font-bold text-gray-800">
                                Reserva tu lugar
                            </h2>
                            <span class="px-3 py-1 rounded-full text-xs font-bold bg-indigo-50 text-indigo-700 border border-indigo-200">
                                Evento Especial
                            </span>
                        </div>

                        @if(!$ventanaAbierta)
                            <div class="mb-5 p-4 bg-amber-50 border border-amber-200 text-amber-800 rounded-xl flex items-start gap-3">
                                <span class="text-amber-500 mt-0.5 font-bold">⏰</span>
                                <div>
                                    <h4 class="font-bold text-sm">Fuera de ventana de reservación</h4>
                                    <p class="text-xs mt-0.5">
                                        Las reservaciones para <strong>{{ $eventoSeleccionado->nombre }}</strong> están abiertas únicamente de
                                        <strong>{{ $eventoSeleccionado->hora_apertura_reservas }}</strong> a <strong>{{ $eventoSeleccionado->hora_cierre_reservas }}</strong> hrs.
                                    </p>
                                </div>
                            </div>
                        @endif

                        <form id="evento-reservacion-form"
                              action="{{ route('reservaciones.eventos.store') }}"
                              method="POST"
                              class="space-y-5"
                              x-data="{ selectedHorarioId: '{{ old('evento_especial_horario_id', '') }}', selectedHorarioLabel: '' }"
                              @submit.prevent="confirmarReservaEvento($event, selectedHorarioId, selectedHorarioLabel)">
                            @csrf

                            <input type="hidden" name="evento_especial_id" value="{{ $eventoSeleccionado->id }}">
                            <input type="hidden" name="fecha" value="{{ $fechaSeleccionada }}">
                            <input type="hidden" name="evento_especial_horario_id" :value="selectedHorarioId" required>

                            <!-- 1. SELECCIÓN DE EVENTO (SI HAY MÁS DE UNO HABILITADO) -->
                            <div>
                                <label class="block text-sm font-semibold text-gray-700 mb-1.5">
                                    Evento habilitado
                                </label>
                                @if($eventosDisponibles->count() > 1)
                                    <select onchange="cambiarEventoOFecha(this.value, '')"
                                            class="w-full rounded-xl border-2 border-indigo-100 bg-gray-50 py-2.5 px-3 text-sm font-bold text-gray-800 focus:border-indigo-500 focus:ring-indigo-500">
                                        @foreach($eventosDisponibles as $evDisp)
                                            <option value="{{ $evDisp->id }}" {{ $evDisp->id === $eventoSeleccionado->id ? 'selected' : '' }}>
                                                {{ $evDisp->nombre }}
                                            </option>
                                        @endforeach
                                    </select>
                                @else
                                    <div class="p-3.5 rounded-xl border-2 border-indigo-100 bg-indigo-50/40">
                                        <div class="font-bold text-indigo-950 text-sm">{{ $eventoSeleccionado->nombre }}</div>
                                        @if($eventoSeleccionado->descripcion)
                                            <div class="text-xs text-indigo-700 mt-0.5">{{ $eventoSeleccionado->descripcion }}</div>
                                        @endif
                                    </div>
                                @endif
                            </div>

                            <!-- 2. FECHAS AUTORIZADAS DEL EVENTO (SOLO MUESTRA LAS CONFIGURADAS Y VIGENTES) -->
                            <div>
                                <label class="block text-sm font-semibold text-gray-700 mb-1.5">
                                    Fechas autorizadas del evento
                                </label>
                                <div class="flex flex-wrap gap-2">
                                    @foreach($eventoSeleccionado->getAttribute('fechas_vigentes') as $fVig)
                                        @php
                                            $fCarb = \Carbon\Carbon::parse($fVig);
                                            $esActiva = ($fVig === $fechaSeleccionada);
                                        @endphp
                                        <button type="button"
                                            onclick="cambiarEventoOFecha('{{ $eventoSeleccionado->id }}', '{{ $fVig }}')"
                                            class="px-3.5 py-2 rounded-xl border-2 text-xs font-bold transition cursor-pointer {{ $esActiva ? 'border-indigo-600 bg-indigo-600 text-white shadow-xs' : 'border-gray-200 bg-white text-gray-700 hover:border-indigo-300' }}">
                                            📅 {{ $fCarb->format('d/m/Y') }}
                                        </button>
                                    @endforeach
                                </div>
                            </div>

                            <!-- 3. NÚMERO DE COLABORADOR Y CORREO -->
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                <div>
                                    <label for="ev_numero_empleado" class="block text-sm font-semibold text-gray-700 mb-1">
                                        Número de colaborador
                                    </label>
                                    <input type="text" name="numero_empleado" id="ev_numero_empleado"
                                           value="{{ old('numero_empleado') }}"
                                           placeholder="Ej. 1024" maxlength="10" pattern="[0-9]{1,10}" required
                                           class="w-full rounded-xl border-2 border-indigo-100 bg-gray-50 py-2.5 px-3 text-sm font-medium focus:border-indigo-500 focus:ring-indigo-500">
                                </div>
                                <div>
                                    <label for="ev_correo" class="block text-sm font-semibold text-gray-700 mb-1">
                                        Correo electrónico
                                    </label>
                                    <input type="email" name="correo" id="ev_correo"
                                           value="{{ old('correo') }}"
                                           placeholder="ejemplo@correo.com" required
                                           class="w-full rounded-xl border-2 border-indigo-100 bg-gray-50 py-2.5 px-3 text-sm font-medium focus:border-indigo-500 focus:ring-indigo-500">
                                </div>
                            </div>

                            <!-- 4. HORARIOS AUTORIZADOS Y CUPOS DISPONIBLES -->
                            <div>
                                <label class="block text-sm font-semibold text-gray-700 mb-2">
                                    Horarios autorizados y disponibilidad
                                </label>
                                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-2.5">
                                    @foreach($horariosDisponibles as $slot)
                                        <button type="button"
                                            @if(!$slot['habilitado']) disabled @endif
                                            @click="selectedHorarioId = '{{ $slot['id'] }}'; selectedHorarioLabel = '{{ addslashes($slot['etiqueta'] . ' (' . $slot['rango'] . ')') }}'"
                                            :class="selectedHorarioId === '{{ $slot['id'] }}'
                                                ? 'bg-indigo-600 text-white border-indigo-600 shadow-md ring-2 ring-indigo-300'
                                                : ({{ $slot['habilitado'] ? 'false' : 'true' }}
                                                    ? 'bg-gray-100 text-gray-400 border-gray-200 cursor-not-allowed'
                                                    : 'bg-gray-50 text-gray-800 border-gray-200 hover:bg-indigo-50 hover:border-indigo-300 cursor-pointer')"
                                            class="p-3 rounded-xl border text-center flex flex-col items-center justify-center transition min-h-[76px]">
                                            <span class="text-xs font-extrabold block">{{ $slot['etiqueta'] }}</span>
                                            <span class="text-[11px] opacity-90 font-mono mt-0.5">{{ $slot['rango'] }}</span>
                                            <span class="text-[10px] font-bold mt-1 px-2 py-0.5 rounded-full"
                                                  :class="selectedHorarioId === '{{ $slot['id'] }}' ? 'bg-indigo-500 text-white' : 'bg-white text-indigo-700 border border-indigo-100'">
                                                {{ $slot['mensaje'] }}
                                            </span>
                                        </button>
                                    @endforeach
                                </div>
                            </div>

                            <button type="submit"
                                @if(!$ventanaAbierta) disabled @endif
                                class="w-full py-3.5 px-6 rounded-xl font-bold text-sm text-white shadow-sm transition {{ $ventanaAbierta ? 'bg-indigo-600 hover:bg-indigo-700 cursor-pointer' : 'bg-gray-300 cursor-not-allowed' }}">
                                Confirmar Reservación en Evento Especial
                            </button>
                        </form>
                    </div>

                    <!-- PANEL INFORMATIVO DEL EVENTO ESPECIAL -->
                    <div class="md:col-span-6 w-full bg-white p-6 sm:p-8 rounded-2xl shadow-sm border border-gray-100 flex flex-col justify-between">
                        <div>
                            <div class="mb-6">
                                <img src="{{ asset('images/logoguilles.jpeg') }}" alt="Comedor Gilou" class="w-44 sm:w-52 h-auto">
                            </div>

                            <h3 class="text-lg font-bold text-gray-800 mb-2">
                                {{ $eventoSeleccionado->nombre }}
                            </h3>
                            <p class="text-sm text-gray-600 leading-relaxed mb-6">
                                {{ $eventoSeleccionado->descripcion ?: 'Programación especial habilitada por administración. Selecciona únicamente una de las fechas y horarios autorizados para garantizar tu lugar.' }}
                            </p>

                            <div class="space-y-3 text-sm text-gray-600">
                                <div class="flex items-center gap-3 p-3 rounded-xl bg-slate-50 border border-gray-100">
                                    <span class="text-lg">⏰</span>
                                    <div>
                                        <span class="font-bold text-gray-800 block text-xs uppercase">Ventana de Reservaciones</span>
                                        <span class="text-xs">De {{ $eventoSeleccionado->hora_apertura_reservas }} a {{ $eventoSeleccionado->hora_cierre_reservas }} hrs.</span>
                                    </div>
                                </div>
                                <div class="flex items-center gap-3 p-3 rounded-xl bg-slate-50 border border-gray-100">
                                    <span class="text-lg">🎟️</span>
                                    <div>
                                        <span class="font-bold text-gray-800 block text-xs uppercase">Cupo Controlado por Horario</span>
                                        <span class="text-xs">Límite de 1 reservación por colaborador por fecha del evento.</span>
                                    </div>
                                </div>
                                <div class="flex items-center gap-3 p-3 rounded-xl bg-slate-50 border border-gray-100">
                                    <span class="text-lg">🔄</span>
                                    <div>
                                        <span class="font-bold text-gray-800 block text-xs uppercase">Retorno Automático</span>
                                        <span class="text-xs">Al concluir las fechas de este evento, el sistema retoma el horario ordinario.</span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                </div>
            @endif
        </div>
    </div>

    <script>
        function cambiarEventoOFecha(eventoId, fecha) {
            const url = new URL(@json(route('reservaciones.eventos.create')));
            if (eventoId) {
                url.searchParams.set('evento_id', eventoId);
            }
            if (fecha) {
                url.searchParams.set('fecha', fecha);
            }
            window.location.href = url.toString();
        }

        async function confirmarReservaEvento(event, horarioId, horarioLabel) {
            const form = event.target;
            const numero = document.getElementById('ev_numero_empleado').value.trim();
            const correo = document.getElementById('ev_correo').value.trim();

            if (!horarioId) {
                Swal.fire({
                    icon: 'warning',
                    title: 'Selecciona un horario',
                    text: 'Debes elegir uno de los horarios disponibles del evento.',
                    confirmButtonColor: '#4f46e5',
                });
                return;
            }

            const baseValidar = @json(url('reservar/eventos-especiales/empleado'));
            const fecha = form.querySelector('input[name="fecha"]').value;
            const eventoId = form.querySelector('input[name="evento_especial_id"]').value;

            try {
                const res = await fetch(`${baseValidar}/${encodeURIComponent(numero)}?correo=${encodeURIComponent(correo)}&fecha=${encodeURIComponent(fecha)}&evento_id=${encodeURIComponent(eventoId)}`, {
                    headers: { 'Accept': 'application/json' }
                });
                const info = await res.json();

                if (!info.success) {
                    Swal.fire({
                        icon: info.already_reserved ? 'info' : 'error',
                        title: info.already_reserved ? 'Reservación existente' : 'Validación fallida',
                        text: info.message || 'Verifica tus datos.',
                        confirmButtonColor: '#4f46e5',
                    });
                    return;
                }

                const [y, m, d] = fecha.split('-');
                const confirm = await Swal.fire({
                    icon: 'question',
                    title: 'Confirmar Reservación',
                    html: `
                        <div class="text-left text-sm space-y-1.5 bg-slate-50 p-4 rounded-xl border border-slate-200 mt-2">
                            <div><strong>Colaborador:</strong> ${info.nombre}</div>
                            <div><strong>Fecha:</strong> ${d}/${m}/${y}</div>
                            <div><strong>Horario:</strong> ${horarioLabel}</div>
                        </div>
                    `,
                    showCancelButton: true,
                    confirmButtonText: 'Confirmar',
                    cancelButtonText: 'Cancelar',
                    confirmButtonColor: '#4f46e5',
                });

                if (confirm.isConfirmed) {
                    form.submit();
                }
            } catch (e) {
                form.submit();
            }
        }

        document.addEventListener('DOMContentLoaded', function () {
            @if(session('success'))
                Swal.fire({
                    icon: 'success',
                    title: '¡Reservación Registrada!',
                    text: @json(session('success')),
                    confirmButtonColor: '#4f46e5',
                });
            @endif
            @if(session('error'))
                Swal.fire({
                    icon: 'error',
                    title: 'No se pudo reservar',
                    text: @json(session('error')),
                    confirmButtonColor: '#4f46e5',
                });
            @endif
        });
    </script>
</x-app-layout>

