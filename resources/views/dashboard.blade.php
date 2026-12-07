@extends('layouts.app')
@section('title', 'Inicio')
@section('section', 'Inicio')
@section('content')
<header class="page-head">
    <div>
        <div class="eyebrow">RESUMEN DEL GIMNASIO</div>
        <h1>Hola, {{ str($gym->users()->first()?->name ?? 'equipo')->before(' ') }} 👋</h1>
        <p>Así va la operación de {{ $gym->name }}.</p>
    </div>
    <div style="display:flex;gap:10px;flex-wrap:wrap" data-push-registration-url="{{ route('notifications.devices.store') }}" data-push-removal-url="{{ route('notifications.devices.destroy') }}">
        <div style="display: none !important;">
            <button class="button" type="button" data-enable-push>Activar notificaciones push</button>
            <button class="button" type="button" data-disable-push>Desactivar en este dispositivo</button>
            <form method="post" action="{{ route('notifications.push.test') }}">
                @csrf
                <button class="button" type="submit">Probar notificación Firebase</button>
            </form>
        </div>
        <a class="button button-primary" href="{{ route('members.create') }}">＋ Registrar miembro</a>
    </div>
    <p class="push-status" data-push-status role="status" aria-live="polite" style="display: none !important;"></p>
</header>

<div class="stats"><article class="stat"><span>Miembros registrados</span><strong>{{ $memberCount }}</strong><small>en tu gimnasio</small></article><article class="stat"><span>Membresías activas</span><strong>{{ $activeCount }}</strong><small>con vigencia al día</small></article><article class="stat"><span>Vencen pronto</span><strong>{{ $expiringCount }}</strong><small>durante los próximos 7 días</small></article><article class="stat"><span>Asistencias de hoy</span><strong>{{ $checkInCount }}</strong><small>entradas registradas</small></article></div>

<div class="dashboard-grid">
    <div class="stack">
        <section class="panel"><div class="panel-head"><h2>Miembros recientes</h2><a href="{{ route('members.index') }}">Ver todos →</a></div>@if($recentMembers->isEmpty())<div class="empty">Todavía no hay miembros. Registra el primero para empezar.</div>@else<div class="table-wrap"><table><thead><tr><th>Miembro</th><th>Plan</th><th>Vigencia</th><th>Estado</th></tr></thead><tbody>@foreach($recentMembers as $member)<tr><td><div class="person"><span class="avatar">{{ str($member->name)->explode(' ')->map(fn($w)=>mb_substr($w,0,1))->take(2)->implode('') }}</span><span><strong>{{ $member->name }}</strong><small>{{ $member->phone ?: 'Sin teléfono' }}</small></span></div></td><td>{{ $member->plan?->name ?? 'Sin plan' }}</td><td>{{ $member->expires_at?->format('d/m/Y') ?? '—' }}</td><td><span class="pill {{ $member->expires_at && $member->expires_at->lt(today()) ? 'pill-red' : 'pill-green' }}">{{ $member->expires_at && $member->expires_at->lt(today()) ? 'Vencida' : 'Activa' }}</span></td></tr>@endforeach</tbody></table></div>@endif</section>

        <section class="panel"><div class="panel-head"><h2>Entrenadores y asignaciones</h2><a href="{{ route('employees.index') }}">Gestionar →</a></div>
            @forelse($trainers as $trainer)
                <div class="plan-line"><span><strong>{{ $trainer->name }}</strong><small>{{ $trainer->specialty }}</small><small>Miembros VIP: {{ $trainer->assignedMembers->isEmpty() ? 'Sin asignar' : $trainer->assignedMembers->pluck('name')->implode(', ').($trainer->assigned_members_count > $trainer->assignedMembers->count() ? ' y '.($trainer->assigned_members_count - $trainer->assignedMembers->count()).' más' : '') }}</small></span><a class="button button-small" href="{{ route('employees.edit',$trainer) }}">Editar</a></div>
            @empty
                <div class="empty">Aún no hay entrenadores registrados. <a href="{{ route('employees.create',['type'=>'trainer']) }}">Registrar entrenador →</a></div>
            @endforelse
        </section>

        <section class="panel"><div class="panel-head"><h2>Accesos rápidos</h2></div><div class="quick-grid"><a href="{{ route('members.create') }}"><b>＋</b>Registrar miembro</a><a href="{{ route('employees.index') }}"><b>♧</b>Gestionar empleados</a><a href="{{ route('plans.create') }}"><b>◇</b>Crear membresía</a><a href="{{ route('routines.create') }}"><b>↗</b>Crear rutina</a><a href="{{ route('check-ins.create') }}"><b>◷</b>Registrar asistencia</a></div></section>
    </div>
    <div class="stack">
        <section class="panel"><div class="panel-head"><h2>Citas de hoy</h2><a href="{{ route('appointments.index') }}">Ver todas →</a></div>
            @forelse($todayAppointments as $appointment)
                <div class="plan-line"><span><strong>{{ $appointment->starts_at->format('H:i') }}–{{ $appointment->ends_at->format('H:i') }} · {{ $appointment->member->name }}</strong><small>{{ $appointment->services->pluck('name')->implode(', ') }}</small></span><strong>${{ number_format($appointment->total_cost,2) }}</strong></div>
            @empty
                <div class="empty">No hay citas programadas para hoy.</div>
            @endforelse
        </section>
        <section class="panel"><div class="panel-head"><h2>Actividad reciente</h2></div>@forelse($recentCheckIns as $checkin)<div class="activity"><span class="activity-dot"></span><div><strong>{{ $checkin->member?->name ?? 'Miembro' }}</strong><p>Registró su entrada · {{ $checkin->checked_in_at->timezone('America/Mexico_City')->format('H:i') }}</p></div></div>@empty<div class="empty">Las asistencias de tus miembros aparecerán aquí.</div>@endforelse</section>
        <section class="panel"><div class="panel-head"><h2>Tus membresías</h2><a href="{{ route('plans.index') }}">Administrar →</a></div>@forelse($plans as $plan)<div class="plan-line"><span>{{ $plan->name }}<small>{{ $plan->members_count }} miembros</small></span><strong>${{ number_format($plan->price, 0) }}</strong></div>@empty<div class="empty">Crea los planes que ofrece tu gimnasio.</div>@endforelse</section>
        <section class="panel trial-card"><div class="eyebrow">TU TIPO DE SUSCRIPCIÓN</div><h2>{{ config('subscription_plans.'.$gym->subscription_plan.'.name', 'Sin plan') }}</h2></section>
        @include('business.summary')
    </div>
</div>
@endsection