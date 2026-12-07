<?php

use App\Http\Controllers\AuthController;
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

Route::get('/', fn () => auth()->check() ? redirect()->route('dashboard') : redirect()->route('login'));

Route::middleware('guest')->group(function () {
    Route::get('/iniciar-sesion', [AuthController::class, 'loginForm'])->name('login');
    Route::post('/iniciar-sesion', [AuthController::class, 'login'])->middleware('throttle:5,1');
    Route::get('/registrar-gimnasio', [AuthController::class, 'registerForm'])->name('register');
    Route::post('/registrar-gimnasio', [AuthController::class, 'register'])->middleware('throttle:5,1');
});

Route::post('/cerrar-sesion', [AuthController::class, 'logout'])->middleware('auth')->name('logout');

Route::middleware('auth')->group(function () {
    Route::get('/mi-negocio/personalizar', [BusinessProfileController::class, 'edit'])->name('business.profile.edit');
    Route::put('/mi-negocio/personalizar', [BusinessProfileController::class, 'update'])->name('business.profile.update');
    Route::get('/suscripcion/planes', [SubscriptionController::class, 'choose'])->name('subscription.choose');
    Route::post('/suscripcion/seleccionar', [SubscriptionController::class, 'select'])->name('subscription.select');
});

Route::middleware(['auth', 'subscription.selected'])->group(function () {
    Route::get('/panel', [DashboardController::class, 'index'])->name('dashboard');
    Route::resource('miembros', MemberController::class)->parameters(['miembros' => 'member'])->names('members')->except(['show']);
    Route::resource('empleados', EmployeeController::class)->parameters(['empleados' => 'employee'])->names('employees')->except(['show']);
    Route::resource('membresias', PlanController::class)->parameters(['membresias' => 'plan'])->names('plans')->except(['show']);
    Route::resource('rutinas', RoutineController::class)->parameters(['rutinas' => 'routine'])->names('routines')->except(['show']);
    Route::get('/citas', [AppointmentController::class, 'index'])->name('appointments.index');
    Route::get('/citas/crear', [AppointmentController::class, 'create'])->name('appointments.create');
    Route::get('/citas/create', [AppointmentController::class, 'create']);
    Route::post('/citas', [AppointmentController::class, 'store'])->name('appointments.store');
    Route::delete('/citas/{appointment}', [AppointmentController::class, 'destroy'])->name('appointments.destroy');
    Route::get('/notificaciones', [NotificationController::class, 'index'])->name('notifications.index');
    Route::post('/notificaciones/leidas', [NotificationController::class, 'markAllRead'])->name('notifications.read-all');
    Route::post('/notificaciones/{notification}/leida', [NotificationController::class, 'markRead'])->name('notifications.read');
    Route::post('/notificaciones/dispositivos', [PushDeviceController::class, 'store'])->name('notifications.devices.store');
    Route::delete('/notificaciones/dispositivos', [PushDeviceController::class, 'destroy'])->name('notifications.devices.destroy');
    Route::post('/notificaciones/probar-push', [PushDeviceController::class, 'test'])->name('notifications.push.test');
    Route::get('/suscripcion', [DashboardController::class, 'subscription'])->name('subscription');
    Route::get('/asistencia/registrar', [DashboardController::class, 'checkInForm'])->name('check-ins.create');
    Route::post('/asistencia', [DashboardController::class, 'checkIn'])->name('check-ins.store');
});
