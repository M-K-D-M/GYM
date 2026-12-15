<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\BusinessDirectoryController;
use App\Http\Controllers\MemberPortalAuthController;
use App\Http\Controllers\ClientPortalController;
use App\Http\Controllers\AppointmentController;
use App\Http\Controllers\BusinessProfileController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\EmployeeController;
use App\Http\Controllers\MemberController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\PushDeviceController;
use App\Http\Controllers\PlanController;
use App\Http\Controllers\RoutineController;
use App\Http\Controllers\SubscriptionController;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => auth()->check() ? redirect()->route(auth()->user()->role === 'client' ? 'client.dashboard' : 'dashboard') : redirect()->route('login'));
Route::get('/negocios', [BusinessDirectoryController::class, 'index'])->name('business-directory.index');

Route::middleware('guest')->group(function () {
    Route::get('/iniciar-sesion', [AuthController::class, 'loginForm'])->name('login');
    Route::post('/iniciar-sesion', [AuthController::class, 'login'])->middleware('throttle:5,1');
    Route::get('/registrar-gimnasio', [AuthController::class, 'registerForm'])->name('register');
    Route::post('/registrar-gimnasio', [AuthController::class, 'register'])->middleware('throttle:5,1');
    Route::get('/acceso-cliente', [MemberPortalAuthController::class, 'registerForm'])->name('client.register');
    Route::post('/acceso-cliente', [MemberPortalAuthController::class, 'register'])->middleware('throttle:5,1');
});

Route::post('/cerrar-sesion', [AuthController::class, 'logout'])->middleware('auth')->name('logout');

Route::middleware(['auth', 'gym.owner'])->group(function () {
    Route::get('/suscripcion/planes', [SubscriptionController::class, 'choose'])->name('subscription.choose');
    Route::post('/suscripcion/seleccionar', [SubscriptionController::class, 'select'])->name('subscription.select');
});

Route::middleware(['auth', 'gym.owner', 'subscription.selected'])->group(function () {
    Route::get('/mi-negocio/personalizar', [BusinessProfileController::class, 'edit'])->name('business.profile.edit');
    Route::put('/mi-negocio/personalizar', [BusinessProfileController::class, 'update'])->name('business.profile.update');
    Route::get('/panel', [DashboardController::class, 'index'])->name('dashboard');
    Route::resource('miembros', MemberController::class)->parameters(['miembros' => 'member'])->names('members')->except(['show']);
    Route::post('/miembros/{member}/codigo-portal', [MemberController::class, 'issuePortalCode'])->name('members.portal-code');
    Route::post('/miembros/{member}/renovar', [MemberController::class, 'renew'])->name('members.renew');
    Route::resource('empleados', EmployeeController::class)->parameters(['empleados' => 'employee'])->names('employees')->except(['show']);
    Route::resource('membresias', PlanController::class)->parameters(['membresias' => 'plan'])->names('plans')->except(['show']);
    Route::resource('rutinas', RoutineController::class)->parameters(['rutinas' => 'routine'])->names('routines')->except(['show']);
    Route::get('/citas', [AppointmentController::class, 'index'])->name('appointments.index');
    Route::get('/citas/crear', [AppointmentController::class, 'create'])->name('appointments.create');
    Route::get('/citas/create', [AppointmentController::class, 'create']);
    Route::post('/citas', [AppointmentController::class, 'store'])->name('appointments.store');
    Route::delete('/citas/{appointment}', [AppointmentController::class, 'destroy'])->name('appointments.destroy');
    Route::patch('/citas/{appointment}/atendida', [AppointmentController::class, 'markAttended'])->name('appointments.attend');
    Route::get('/notificaciones', [NotificationController::class, 'index'])->name('notifications.index');
    Route::get('/notificaciones/contador', [NotificationController::class, 'unreadCount'])->name('notifications.unread-count');
    Route::post('/notificaciones/promocion', [NotificationController::class, 'promote'])->name('notifications.promote');
    Route::post('/notificaciones/leidas', [NotificationController::class, 'markAllRead'])->name('notifications.read-all');
    Route::post('/notificaciones/{notification}/leida', [NotificationController::class, 'markRead'])->name('notifications.read');
    Route::post('/notificaciones/dispositivos', [PushDeviceController::class, 'store'])->name('notifications.devices.store');
    Route::delete('/notificaciones/dispositivos', [PushDeviceController::class, 'destroy'])->name('notifications.devices.destroy');
    Route::get('/suscripcion', [DashboardController::class, 'subscription'])->name('subscription');
    Route::get('/asistencia/registrar', [DashboardController::class, 'checkInForm'])->name('check-ins.create');
    Route::post('/asistencia', [DashboardController::class, 'checkIn'])->name('check-ins.store');
});

Route::middleware(['auth', 'gym.client'])->prefix('cliente')->name('client.')->group(function () {
    Route::get('/', [ClientPortalController::class, 'dashboard'])->name('dashboard');
    Route::get('/rutinas', [ClientPortalController::class, 'routines'])->name('routines.index');
    Route::get('/reservar', [ClientPortalController::class, 'create'])->name('booking.create');
    Route::get('/entrenadores-disponibles', [ClientPortalController::class, 'availableTrainers'])->name('booking.trainers');
    Route::post('/reservar', [ClientPortalController::class, 'store'])->middleware('throttle:10,1')->name('booking.store');
    Route::delete('/citas/{appointment}', [ClientPortalController::class, 'cancel'])->name('booking.cancel');
    Route::post('/notificaciones/dispositivos', [PushDeviceController::class, 'store'])->name('notifications.devices.store');
    Route::delete('/notificaciones/dispositivos', [PushDeviceController::class, 'destroy'])->name('notifications.devices.destroy');
});
