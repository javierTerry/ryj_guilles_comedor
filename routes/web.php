<?php

use App\Http\Controllers\ProfileController;
use App\Http\Controllers\EmpleadoController;
use App\Http\Controllers\RegistroComedorController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ReservacionController;
use App\Http\Controllers\ReporteController;
use App\Http\Controllers\EncuestaController;
use App\Http\Controllers\Admin\MenuRoleController;
use App\Http\Controllers\FreeBookingController;
use App\Http\Controllers\DiaInhabilController;
use App\Http\Controllers\EventoEspecialController;
use App\Http\Controllers\ReservacionEventoController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return redirect()->route('reservaciones.create');
});

Route::get('/dashboard', [DashboardController::class, 'index'])->middleware(['auth', 'verified'])->name('dashboard');
Route::post('/dashboard/send-email', [DashboardController::class, 'sendReportEmail'])->middleware(['auth'])->name('dashboard.send_email');

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    // Rutas para Gestión de Empleados
    Route::get('empleados/template', [EmpleadoController::class, 'downloadTemplate'])->name('empleados.template');
    Route::post('empleados/import', [EmpleadoController::class, 'import'])->name('empleados.import');
    Route::resource('empleados', EmpleadoController::class)->except(['create', 'show', 'edit']);
    Route::patch('empleados/{empleado}/toggle', [EmpleadoController::class, 'toggleStatus'])->name('empleados.toggle');

    // Rutas para Reportes de Visitas, Reservaciones, Encuestas e ISU PDF y Exportación CSV
    Route::get('reportes', [ReporteController::class, 'index'])->name('reportes.index');
    Route::get('reportes/exportar', [ReporteController::class, 'exportCsv'])->name('reportes.export');
    Route::get('reportes/visitas', [ReporteController::class, 'visitas'])->name('reportes.visitas');
    Route::get('reportes/visitas/exportar', [ReporteController::class, 'exportVisitasCsv'])->name('reportes.visitas_export');
    Route::get('reportes/reservas', [ReporteController::class, 'reservas'])->name('reportes.reservas');
    Route::get('reportes/reservas/exportar', [ReporteController::class, 'exportReservasCsv'])->name('reportes.reservas_export');
    Route::get('reportes/encuestas', [ReporteController::class, 'encuestas'])->name('reportes.encuestas');
    Route::get('reportes/encuestas/exportar', [ReporteController::class, 'exportEncuestasCsv'])->name('reportes.encuestas_export');
    Route::get('reportes/isu', [ReporteController::class, 'isu'])->name('reportes.isu');
});

// Rutas de Administración Exclusivas para Super Admin (Rol 1)
Route::middleware(['auth', 'role:1'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('menu-roles', [MenuRoleController::class, 'index'])->name('menu-roles.index');
    Route::get('menu-roles/visibilidad-menus', [MenuRoleController::class, 'menus'])->name('menu-roles.menus');
    Route::put('menu-roles/visibilidad-menus', [MenuRoleController::class, 'updateMenuRoles'])->name('menu-roles.update-menus');
    Route::get('menu-roles/usuarios', [MenuRoleController::class, 'users'])->name('menu-roles.users');
    Route::patch('menu-roles/usuarios/{user}', [MenuRoleController::class, 'updateUserRole'])->name('menu-roles.update-user-role');
});

// Rutas Públicas para Control de Comedor
Route::get('comedor', [RegistroComedorController::class, 'index'])->name('comedor.index');
Route::post('comedor/registrar', [RegistroComedorController::class, 'store'])->name('comedor.registrar');

// Rutas Públicas para Reservaciones
Route::get('reservar', [ReservacionController::class, 'create'])->name('reservaciones.create');
Route::post('reservar', [ReservacionController::class, 'store'])->name('reservaciones.store');
Route::get('reservar/empleado/{numero_empleado}', [ReservacionController::class, 'getEmpleadoInfo'])->name('reservaciones.empleado_info');
Route::get('reservar/cancelar', [ReservacionController::class, 'cancelView'])->name('reservaciones.cancel_view');
Route::post('reservar/buscar-reservacion', [ReservacionController::class, 'buscarReservacion'])->name('reservaciones.buscar_reservacion');
Route::post('reservar/cancelar', [ReservacionController::class, 'cancelStore'])->name('reservaciones.cancel_store');

// Rutas Públicas para Reservaciones de Eventos Especiales
Route::prefix('reservar/eventos-especiales')->name('reservaciones.eventos.')->group(function () {
    Route::get('/', [ReservacionEventoController::class, 'create'])->name('create');
    Route::post('/', [ReservacionEventoController::class, 'store'])->name('store');
    Route::get('/empleado/{numero_empleado}', [ReservacionEventoController::class, 'validarEmpleado'])->name('empleado_info');
});

// Rutas para Gestión de Reservas Libres (Admin y Super-Admin)
Route::middleware(['auth', 'role:admin,super-admin'])->prefix('reservas/libres')->name('reservas.libres.')->group(function () {
    Route::get('/', [FreeBookingController::class, 'index'])->name('index');
    Route::post('/', [FreeBookingController::class, 'store'])->name('store');
    Route::patch('/{freeBooking}/status', [FreeBookingController::class, 'updateStatus'])->name('update_status');
});

// Rutas para Calendario de Días Inhábiles (Admin y Super-Admin)
Route::middleware(['auth', 'role:admin,super-admin'])->prefix('dias-inhabiles')->name('dias-inhabiles.')->group(function () {
    Route::get('/', [DiaInhabilController::class, 'index'])->name('index');
    Route::post('/', [DiaInhabilController::class, 'store'])->name('store');
    Route::put('/{diaInhabil}', [DiaInhabilController::class, 'update'])->name('update');
    Route::patch('/{diaInhabil}/status', [DiaInhabilController::class, 'updateStatus'])->name('update_status');
});

// Rutas para Gestión de Eventos Especiales en Configuración (Admin y Super-Admin)
Route::middleware(['auth', 'role:admin,super-admin'])->prefix('eventos-especiales')->name('eventos-especiales.')->group(function () {
    Route::get('/', [EventoEspecialController::class, 'index'])->name('index');
    Route::post('/', [EventoEspecialController::class, 'store'])->name('store');
    Route::put('/{eventoEspecial}', [EventoEspecialController::class, 'update'])->name('update');
    Route::patch('/{eventoEspecial}/habilitar', [EventoEspecialController::class, 'toggleHabilitado'])->name('toggle_habilitado');
    Route::patch('/{eventoEspecial}/status', [EventoEspecialController::class, 'updateStatus'])->name('update_status');
});

// Rutas Públicas para Encuesta de Satisfacción del Comedor
Route::get('encuesta', [EncuestaController::class, 'create'])->name('encuestas.create');
Route::post('encuesta/validar', [EncuestaController::class, 'validarEmpleado'])->name('encuestas.validar');
Route::post('encuesta/guardar', [EncuestaController::class, 'store'])->name('encuestas.store');

require __DIR__ . '/auth.php';
