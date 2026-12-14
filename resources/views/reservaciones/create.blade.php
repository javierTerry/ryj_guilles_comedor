<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('Reservación de Comedor') }}
        </h2>
    </x-slot>

    <!-- Estilos de fuentes e identidad visual -->
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Dancing+Script:wght@700&family=Playfair+Display:ital,wght@0,700;1,700&display=swap');

        .font-brand-logo-cursive {
            font-family: 'Dancing Script', cursive;
        }

        .font-brand-logo-serif {
            font-family: 'Playfair Display', serif;
        }
    </style>

    <div class="py-8">
        <div class="w-full max-w-[95%] lg:max-w-[90%] mx-auto px-4 sm:px-6 lg:px-8">

            <!-- SUBMENÚ DE NAVEGACIÓN DE RESERVACIONES -->
            <div class="flex items-center space-x-2 border-b border-gray-200 mb-6 pb-2">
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

            <div class="grid grid-cols-1 md:grid-cols-12 gap-6 lg:gap-8 items-stretch">

                <!-- TARJETA DEL FORMULARIO DE RESERVACIONES -->
                <div id="panel-reservacion"
                    class="md:col-span-5 w-full bg-white p-6 sm:p-8 lg:p-10 rounded-2xl shadow-sm border border-gray-100 flex flex-col justify-start h-full">
                    <h2 class="text-2xl sm:text-3xl font-bold text-gray-800 mb-6">
                        Haz tu reservación
                    </h2>

                    @if(!$reservasAbiertas)
                        <div
                            class="mb-6 p-4 bg-amber-50 border border-amber-200 text-amber-800 rounded-xl flex items-start gap-3">
                            <span class="text-amber-500 mt-0.5">
                                <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                                </svg>
                            </span>
                            <div>
                                <h4 class="font-bold text-sm">Reservaciones no iniciadas</h4>
                                <p class="text-xs mt-0.5">El registro de reservaciones diarias está programado para iniciar
                                    a las 8:00 a.m.</p>
                            </div>
                        </div>
                    @endif

                    <form id="reservacion-form" action="{{ route('reservaciones.store') }}" method="POST"
                        class="space-y-6" x-data="{ 
                        selectedHora: '{{ old('hora', '') }}'
                    }" @submit.prevent="confirmarReservacion($event)">
                        @csrf

                        <!-- NÚMERO DE COLABORADOR -->
                        <div class="space-y-2">
                            <label for="numero_empleado" class="block text-sm font-semibold text-gray-700">
                                Número de colaborador
                            </label>
                            <div
                                class="flex rounded-xl border-2 border-indigo-100 bg-gray-50 overflow-hidden focus-within:border-indigo-500 focus-within:ring-2 focus-within:ring-indigo-500/20 transition duration-200">
                                <span class="inline-flex items-center pl-4 pr-2 text-indigo-400">
                                    <!-- User Icon -->
                                    <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                            d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                                    </svg>
                                </span>
                                <input type="text" name="numero_empleado" id="numero_empleado"
                                    value="{{ old('numero_empleado') }}" placeholder="Ingrese su número de colaborador"
                                    maxlength="10" pattern="[0-9]{1,10}"
                                    title="Debe contener hasta 10 dígitos numéricos" required
                                    class="border-0 bg-transparent flex-1 block w-full text-gray-700 placeholder-gray-400 font-medium py-3 px-2 focus:ring-0 focus:outline-none" />
                            </div>
                        </div>

                        <!-- CORREO ELECTRÓNICO -->
                        <div class="space-y-2">
                            <label for="correo" class="block text-sm font-semibold text-gray-700">
                                Correo electrónico registrado
                            </label>
                            <div
                                class="flex rounded-xl border-2 border-indigo-100 bg-gray-50 overflow-hidden focus-within:border-indigo-500 focus-within:ring-2 focus-within:ring-indigo-500/20 transition duration-200">
                                <span class="inline-flex items-center pl-4 pr-2 text-indigo-400">
                                    <!-- Mail Icon -->
                                    <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                            d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z" />
                                    </svg>
                                </span>
                                <input type="email" name="correo" id="correo" value="{{ old('correo') }}"
                                    placeholder="ejemplo@correo.com" required
                                    class="border-0 bg-transparent flex-1 block w-full text-gray-700 placeholder-gray-400 font-medium py-3 px-2 focus:ring-0 focus:outline-none" />
                            </div>
                        </div>

                        <!-- FECHA DE RESERVACIÓN -->
                        <div class="space-y-2" id="reservation-date-picker-container"
                            data-has-free-booking="{{ !empty($activeFreeBooking) ? 'true' : 'false' }}"
                            data-allowed-dates='@json($allowedDates ?? [$today])'
                            data-today="{{ $today }}">
                            <div class="flex items-center justify-between">
                                <label for="fecha_reservacion" class="block text-sm font-semibold text-gray-700">
                                    Fecha de reservación
                                </label>
                                @if (!empty($activeFreeBooking))
                                    <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-xs font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                                        Reserva Libre Activa
                                    </span>
                                @endif
                            </div>

                            <input type="hidden" name="fecha" id="fecha_reservacion" value="{{ $fecha }}" />

                            @if (!empty($fechaEsInhabil))
                                <!-- Sin fechas disponibles por Día Inhábil -->
                                <div data-testid="alerta-dia-inhabil" class="p-4 rounded-xl border-2 border-rose-200 bg-rose-50 text-rose-900">
                                    <div class="flex items-start gap-3">
                                        <span class="text-rose-600 mt-0.5 font-bold">⛔</span>
                                        <div>
                                            <p class="text-sm font-bold">Sin servicio de comedor (Fecha inhábil)</p>
                                            <p class="text-xs text-rose-700 mt-0.5">
                                                {{ $todayInhabil?->tipo_label ?? 'Suspensión' }}: {{ $todayInhabil?->motivo ?? 'No hay fechas habilitadas para reservar.' }}
                                            </p>
                                        </div>
                                    </div>
                                </div>
                            @elseif (!empty($activeFreeBooking))
                                <!-- Opciones condicionales cuando existe Reserva Libre activa -->
                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                    @if (empty($todayInhabil))
                                        <!-- Opción: Hoy -->
                                        <button type="button" data-date-target="{{ $today }}"
                                            class="flex items-center gap-3 p-3 rounded-xl border-2 text-left transition duration-200 {{ $fecha === $today ? 'border-indigo-600 bg-indigo-50/60 text-indigo-950 shadow-sm ring-1 ring-indigo-500' : 'border-gray-200 bg-white hover:bg-gray-50 text-gray-700' }}">
                                            <div class="w-9 h-9 rounded-lg {{ $fecha === $today ? 'bg-indigo-600 text-white' : 'bg-gray-100 text-gray-500' }} flex items-center justify-center shrink-0">
                                                <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                        d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                                                </svg>
                                            </div>
                                            <div class="min-w-0 flex-1">
                                                <span class="block text-[11px] font-semibold text-gray-500 uppercase tracking-wider">Día Actual</span>
                                                <span class="block text-sm font-bold truncate">
                                                    Hoy: {{ \Carbon\Carbon::parse($today)->translatedFormat('j \d\e F') }}
                                                </span>
                                            </div>
                                            @if($fecha === $today)
                                                <span class="text-indigo-600">
                                                    <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 20 20">
                                                        <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd" />
                                                    </svg>
                                                </span>
                                            @endif
                                        </button>
                                    @endif

                                    <!-- Opciones de Fechas en Reserva Libre Activa -->
                                    @foreach ($reservasLibresActivas as $reservaLibre)
                                        @php
                                            $freeDateStr = $reservaLibre->booking_date->format('Y-m-d');
                                        @endphp
                                        <button type="button" data-date-target="{{ $freeDateStr }}"
                                            class="flex items-center gap-3 p-3 rounded-xl border-2 text-left transition duration-200 {{ $fecha === $freeDateStr ? 'border-emerald-600 bg-emerald-50/60 text-emerald-950 shadow-sm ring-1 ring-emerald-500' : 'border-gray-200 bg-white hover:bg-gray-50 text-gray-700' }}">
                                            <div class="w-9 h-9 rounded-lg {{ $fecha === $freeDateStr ? 'bg-emerald-600 text-white' : 'bg-emerald-100 text-emerald-700' }} flex items-center justify-center shrink-0">
                                                <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                        d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                                                </svg>
                                            </div>
                                            <div class="min-w-0 flex-1">
                                                <span class="block text-[11px] font-semibold text-emerald-700 uppercase tracking-wider">Reserva Libre</span>
                                                <span class="block text-sm font-bold truncate">
                                                    {{ $reservaLibre->booking_date->translatedFormat('j \d\e F') }}
                                                </span>
                                            </div>
                                            @if($fecha === $freeDateStr)
                                                <span class="text-emerald-600">
                                                    <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 20 20">
                                                        <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd" />
                                                    </svg>
                                                </span>
                                            @endif
                                        </button>
                                    @endforeach
                                </div>
                                <p class="text-xs text-gray-500 mt-1">
                                    <span class="font-semibold text-emerald-700">Reserva libre activa:</span> El selector limita las opciones al día de hoy y a la fecha configurada. Otras fechas no están disponibles.
                                </p>
                            @else
                                <!-- Flujo Estándar cuando NO existe Reserva Libre activa -->
                                <div
                                    class="flex items-center gap-3 p-3.5 rounded-xl border-2 border-indigo-100 bg-indigo-50/30 text-indigo-900 font-semibold transition duration-200">
                                    <span class="text-indigo-500">
                                        <!-- Calendar Icon -->
                                        <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                                        </svg>
                                    </span>
                                    <span>Hoy: {{ \Carbon\Carbon::parse($today)->translatedFormat('j \d\e F \d\e Y') }}</span>
                                </div>
                                <p class="text-xs text-gray-400 mt-1">
                                    Flujo normal del sistema: reservaciones para el día en curso.
                                </p>
                            @endif
                        </div>

                        <!-- Campo oculto para enviar la hora seleccionada -->
                        <input type="hidden" name="hora" :value="selectedHora" required />

                        <!-- HORA BUTTONS SECTION -->
                        <div class="space-y-3">
                            <label class="block text-sm font-semibold text-gray-700">
                                Selección rápida de horario
                            </label>
                            <div
                                style="display: flex; flex-direction: row; gap: 8px; width: 100%; justify-content: space-between; align-items: stretch;">
                                <!-- 12:30 Button -->
                                <button type="button" @click="selectedHora = '12:30'"
                                    @if(!$horariosStatus['12:30']['habilitado']) disabled @endif
                                    :class="selectedHora === '12:30' ? 'bg-indigo-600 text-white border-indigo-600 shadow-md ring-2 ring-indigo-300' : (@json(!$horariosStatus['12:30']['habilitado']) ? 'bg-gray-100/90 text-gray-400 border-gray-200 cursor-not-allowed' : 'bg-gray-50 text-gray-700 border-gray-200 hover:bg-indigo-50 hover:border-indigo-200')"
                                    style="flex: 1 1 0%; min-width: 0; display: flex; flex-direction: column; align-items: center; justify-content: center; padding: 12px 4px; border-radius: 16px; border-width: 1px; border-style: solid; text-align: center; transition: all 0.2s; min-height: 66px;">
                                    <span class="font-bold text-xs sm:text-sm truncate w-full block"
                                        :class="selectedHora === '12:30' ? 'text-white' : ''">12:30 p.m. a</p> 1:00
                                        p.m.</span>
                                    <span class="text-[11px] sm:text-xs truncate w-full block mt-0.5"
                                        :class="selectedHora === '12:30' ? 'text-indigo-100' : ''">
                                        {{ $horariosStatus['12:30']['reservados'] }}/{{ $horariosStatus['12:30']['capacidad'] }}
                                    </span>
                                </button>

                                <!-- 13:15 Button -->
                                <button type="button" @click="selectedHora = '13:15'"
                                    @if(!$horariosStatus['13:15']['habilitado']) disabled @endif
                                    :class="selectedHora === '13:15' ? 'bg-indigo-600 text-white border-indigo-600 shadow-md ring-2 ring-indigo-300' : (@json(!$horariosStatus['13:15']['habilitado']) ? 'bg-gray-100/90 text-gray-400 border-gray-200 cursor-not-allowed' : 'bg-gray-50 text-gray-700 border-gray-200 hover:bg-indigo-50 hover:border-indigo-200')"
                                    style="flex: 1 1 0%; min-width: 0; display: flex; flex-direction: column; align-items: center; justify-content: center; padding: 12px 4px; border-radius: 16px; border-width: 1px; border-style: solid; text-align: center; transition: all 0.2s; min-height: 66px;">
                                    <span class="font-bold text-xs sm:text-sm truncate w-full block"
                                        :class="selectedHora === '13:15' ? 'text-white' : ''">1:15 p.m. a</p> 1:45
                                        p.m</span>
                                    <span class="text-[11px] sm:text-xs truncate w-full block mt-0.5"
                                        :class="selectedHora === '13:15' ? 'text-indigo-100' : ''">
                                        {{ $horariosStatus['13:15']['reservados'] }}/{{ $horariosStatus['13:15']['capacidad'] }}
                                    </span>
                                </button>

                                <!-- 14:00 Button -->
                                <button type="button" @click="selectedHora = '14:00'"
                                    @if(!$horariosStatus['14:00']['habilitado']) disabled @endif
                                    :class="selectedHora === '14:00' ? 'bg-indigo-600 text-white border-indigo-600 shadow-md ring-2 ring-indigo-300' : (@json(!$horariosStatus['14:00']['habilitado']) ? 'bg-gray-100/90 text-gray-400 border-gray-200 cursor-not-allowed' : 'bg-gray-50 text-gray-700 border-gray-200 hover:bg-indigo-50 hover:border-indigo-200')"
                                    style="flex: 1 1 0%; min-width: 0; display: flex; flex-direction: column; align-items: center; justify-content: center; padding: 12px 4px; border-radius: 16px; border-width: 1px; border-style: solid; text-align: center; transition: all 0.2s; min-height: 66px;">
                                    <span class="font-bold text-xs sm:text-sm truncate w-full block"
                                        :class="selectedHora === '14:00' ? 'text-white' : ''">2:00 p.m. a</p> 2:30
                                        p.m.</span>
                                    <span class="text-[11px] sm:text-xs truncate w-full block mt-0.5"
                                        :class="selectedHora === '14:00' ? 'text-indigo-100' : ''">
                                        {{ $horariosStatus['14:00']['reservados'] }}/{{ $horariosStatus['14:00']['capacidad'] }}
                                    </span>
                                </button>

                                <!-- 14:45 Button -->
                                <button type="button" @click="selectedHora = '14:45'"
                                    @if(!$horariosStatus['14:45']['habilitado']) disabled @endif
                                    :class="selectedHora === '14:45' ? 'bg-indigo-600 text-white border-indigo-600 shadow-md ring-2 ring-indigo-300' : (@json(!$horariosStatus['14:45']['habilitado']) ? 'bg-gray-100/90 text-gray-400 border-gray-200 cursor-not-allowed' : 'bg-gray-50 text-gray-700 border-gray-200 hover:bg-indigo-50 hover:border-indigo-200')"
                                    style="flex: 1 1 0%; min-width: 0; display: flex; flex-direction: column; align-items: center; justify-content: center; padding: 12px 4px; border-radius: 16px; border-width: 1px; border-style: solid; text-align: center; transition: all 0.2s; min-height: 66px;">
                                    <span class="font-bold text-xs sm:text-sm truncate w-full block"
                                        :class="selectedHora === '14:45' ? 'text-white' : ''">2:45 p.m. a</p> 3:15
                                        p.m.</span>
                                    <span class="text-[11px] sm:text-xs truncate w-full block mt-0.5"
                                        :class="selectedHora === '14:45' ? 'text-indigo-100' : ''">
                                        {{ $horariosStatus['14:45']['reservados'] }}/{{ $horariosStatus['14:45']['capacidad'] }}
                                    </span>
                                </button>

                                <!-- 15:30 Button (Acceso libre) -->
                                <button type="button" @click="selectedHora = '15:30'"
                                    @if(!$horariosStatus['15:30']['habilitado']) disabled @endif
                                    :class="selectedHora === '15:30' ? 'bg-emerald-600 text-white border-emerald-600 shadow-md ring-2 ring-emerald-300' : (@json(!$horariosStatus['15:30']['habilitado']) ? 'bg-gray-100/90 text-gray-400 border-gray-200 cursor-not-allowed' : 'bg-emerald-50 text-emerald-800 border-emerald-200 hover:bg-emerald-100')"
                                    style="flex: 1 1 0%; min-width: 0; display: flex; flex-direction: column; align-items: center; justify-content: center; padding: 12px 4px; border-radius: 16px; border-width: 1px; border-style: solid; text-align: center; transition: all 0.2s; min-height: 66px;">
                                    <span class="font-bold text-xs sm:text-sm truncate w-full block"
                                        :class="selectedHora === '15:30' ? 'text-white' : ''">3:30 p.m. a</p> 4:30
                                        p.m.</span>
                                    <span
                                        class="text-[11px] sm:text-xs truncate w-full block mt-0.5 {{ old('hora') === '15:30' ? 'text-emerald-100' : 'text-emerald-600 font-bold' }}"
                                        :class="selectedHora === '15:30' ? 'text-emerald-100' : ''">
                                        Acceso libre
                                    </span>
                                </button>
                            </div>
                        </div>

                        <!-- BOTÓN RESERVAR -->
                        <div class="pt-2">
                            <button type="submit"
                                class="w-full flex items-center justify-center gap-2 py-3.5 px-4 bg-indigo-600 hover:bg-indigo-700 active:bg-indigo-900 text-white rounded-xl font-semibold text-base transition duration-200 focus:outline-none focus:ring-2 focus:ring-indigo-500 shadow-sm">
                                <!-- Calendar Check Icon -->
                                <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4" />
                                </svg>
                                Reservar
                            </button>
                        </div>

                    </form>
                </div>

                <!-- PANEL INFORMATIVO REUTILIZABLE -->
                @include('reservaciones.partials.panel-informativo')


            </div>
        </div>
    </div>

    @if (session('success_reservation'))
        <script>
            document.addEventListener('DOMContentLoaded', function () {
                Swal.fire({
                    icon: 'success',
                    title: '¡Reservación Exitosa!',
                    html: `
                                <div class="text-left mt-2 p-3 bg-gray-50 rounded-lg border border-gray-100 text-sm space-y-2">
                                    <div><span class="font-bold text-gray-500">Colaborador:</span> <span class="text-gray-900 font-semibold">{{ session('success_reservation')['empleado'] }}</span></div>
                                    <div><span class="font-bold text-gray-500">Fecha:</span> <span class="text-gray-900 font-semibold">{{ \Carbon\Carbon::parse(session('success_reservation')['fecha'])->format('d/m/Y') }}</span></div>
                                    <div><span class="font-bold text-gray-500">Horario:</span> <span class="text-indigo-600 font-bold bg-indigo-50 px-2 py-0.5 rounded text-xs">{{ session('success_reservation')['hora'] }} p.m.</span></div>
                                </div>
                            `,
                    confirmButtonText: 'Entendido',
                    confirmButtonColor: '#4f46e5',
                    customClass: {
                        popup: 'rounded-2xl border border-gray-100'
                    }
                });
            });
        </script>
    @endif

    <script>
        function confirmarReservacion(event) {
            const form = event.target;
            const hora = form.querySelector('input[name="hora"]').value;
            const numEmp = document.getElementById('numero_empleado').value.trim();
            const correo = document.getElementById('correo').value.trim();
            const fechaVal = form.querySelector('input[name="fecha"]')?.value || '{{ $today }}';
            const isToday = (fechaVal === '{{ $today }}');

            const requireReservation = @json(config('app.require_reservation', false));

            // Validación de horario de apertura (8:00 a.m.) en modo normal sólo si es hoy
            const now = new Date();
            const currentHour = now.getHours();
            const currentMinute = now.getMinutes();
            const currentTimeMinutes = currentHour * 60 + currentMinute;

            if (isToday && requireReservation && currentTimeMinutes < 480) {
                Swal.fire({
                    icon: 'error',
                    title: 'Reservaciones no iniciadas',
                    text: 'El horario para empezar la reserva del día de hoy solo puede ser después de las 8:00 a.m.',
                    confirmButtonColor: '#4f46e5'
                });
                return;
            }

            if (!hora) {
                Swal.fire({
                    icon: 'warning',
                    title: 'Horario requerido',
                    text: 'Por favor, elija uno de los horarios disponibles.',
                    confirmButtonColor: '#4f46e5'
                });
                return;
            }

            // Validación de límites de 15 minutos de anticipación sólo si es hoy
            const limits = {
                '12:30': 12 * 60 + 15,
                '13:15': 13 * 60 + 0,
                '14:00': 13 * 60 + 45,
                '14:45': 14 * 60 + 30,
                '15:30': 15 * 60 + 15
            };

            if (isToday && requireReservation && limits[hora] && currentTimeMinutes >= limits[hora]) {
                Swal.fire({
                    icon: 'error',
                    title: 'Horario expirado',
                    text: 'El tiempo límite para reservar el horario de las ' + hora + ' p.m. para hoy ha expirado.',
                    confirmButtonColor: '#4f46e5'
                });
                return;
            }

            if (!numEmp) {
                Swal.fire({
                    icon: 'warning',
                    title: 'Número requerido',
                    text: 'Por favor, ingrese su número de colaborador.',
                    confirmButtonColor: '#4f46e5'
                });
                return;
            }

            if (!correo) {
                Swal.fire({
                    icon: 'warning',
                    title: 'Correo requerido',
                    text: 'Por favor, ingrese su correo electrónico registrado.',
                    confirmButtonColor: '#4f46e5'
                });
                return;
            }

            Swal.fire({
                title: 'Cargando...',
                text: 'Buscando datos del colaborador',
                allowOutsideClick: false,
                didOpen: () => {
                    Swal.showLoading();
                }
            });

            const url = "{{ route('reservaciones.empleado_info', ['numero_empleado' => ':num']) }}".replace(':num', numEmp) 
                + '?correo=' + encodeURIComponent(correo)
                + '&fecha=' + encodeURIComponent(fechaVal);

            fetch(url)
                .then(response => {
                    if (!response.ok) {
                        throw new Error('Error de conexión con el servidor.');
                    }
                    return response.json();
                })
                .then(data => {
                    if (!data.success) {
                        if (data.already_reserved) {
                            Swal.fire({
                                icon: 'warning',
                                title: 'Reservación ya registrada',
                                text: data.message,
                                confirmButtonColor: '#4f46e5',
                                customClass: {
                                    popup: 'rounded-2xl border border-gray-100'
                                }
                            });
                            return;
                        }

                        // Error de discrepancia o de no registrado
                        Swal.fire({
                            icon: 'error',
                            title: 'Error de validación',
                            text: data.message || 'El número de colaborador o correo no pertenecen al registro.',
                            confirmButtonColor: '#4f46e5',
                            customClass: {
                                popup: 'rounded-2xl border border-gray-100'
                            }
                        });
                        return;
                    }
                    Swal.close();

                    const fechaPartes = fechaVal.split('-');
                    const fechaDisplay = fechaPartes.length === 3 
                        ? `${fechaPartes[2]}/${fechaPartes[1]}/${fechaPartes[0]}` 
                        : fechaVal;

                    Swal.fire({
                        title: '¿Confirmar Reservación?',
                        html: `
                            <div class="text-left mt-2 p-3 bg-gray-50 rounded-lg border border-gray-100 text-sm space-y-2">
                                <div><span class="font-bold text-gray-500">Colaborador:</span> <span class="text-gray-900 font-semibold">${data.nombre}</span></div>
                                <div><span class="font-bold text-gray-500">Fecha:</span> <span class="text-indigo-900 font-bold bg-indigo-50 px-2 py-0.5 rounded text-xs">${fechaDisplay}</span></div>
                                <div><span class="font-bold text-gray-500">Horario:</span> <span class="text-indigo-600 font-bold bg-indigo-50 px-2 py-0.5 rounded text-xs">${hora} p.m.</span></div>
                            </div>
                        `,
                        icon: 'question',
                        showCancelButton: true,
                        confirmButtonText: 'Sí, Reservar',
                        cancelButtonText: 'Cancelar',
                        confirmButtonColor: '#4f46e5',
                        cancelButtonColor: '#ef4444',
                        customClass: {
                            popup: 'rounded-2xl border border-gray-100'
                        }
                    }).then((result) => {
                        if (result.isConfirmed) {
                            form.submit();
                        }
                    });
                })
                .catch(error => {
                    Swal.fire({
                        icon: 'error',
                        title: 'Error',
                        text: error.message,
                        confirmButtonColor: '#4f46e5'
                    });
                });
        }
    </script>
</x-app-layout>