<!doctype html>
@php($businessProfile = auth()->user()?->gym)
@php($businessBackground = $businessProfile?->background_mode === 'gradient' ? 'linear-gradient(135deg, '.($businessProfile?->brand_background ?? '#101411').' 0%, '.($businessProfile?->brand_background_secondary ?? '#293a27').' 100%)' : ($businessProfile?->brand_background ?? '#101411'))
<html lang="es" style="--green: {{ $businessProfile?->brand_primary ?? '#b8f36b' }}; --yellow: {{ $businessProfile?->brand_accent ?? '#f3d17f' }}; --sidebar-bg: {{ $businessProfile?->brand_sidebar ?? '#131815' }}">
<head>
    <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#101211">
    <link rel="manifest" href="{{ asset('manifest.webmanifest') }}">
    <link rel="icon" href="{{ asset('icons/forja.svg') }}" type="image/svg+xml">
    <link rel="apple-touch-icon" href="{{ asset('icons/forja-192.png') }}">
    <title>@yield('title', 'Panel') · {{ $businessProfile?->name ?? 'Forja' }}</title>
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
    <link rel="stylesheet" href="{{ asset('css/subscription.css') }}">
    <link rel="stylesheet" href="{{ asset('css/business-setup.css') }}">
    <link rel="stylesheet" href="{{ asset('css/business-summary.css') }}">
    <link rel="stylesheet" href="{{ asset('css/member-injuries.css') }}">
    <link rel="stylesheet" href="{{ asset('css/appointments.css') }}">
    <link rel="stylesheet" href="{{ asset('css/routines.css') }}">
    <link rel="stylesheet" href="{{ asset('css/notifications.css') }}">
    <link rel="stylesheet" href="{{ asset('css/client-portal.css') }}">
    @if(request()->routeIs('dashboard'))
        <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/driver.js@1.14.0/dist/driver.css">
        <link rel="stylesheet" href="{{ asset('css/driver-tour.css') }}">
    @endif
</head>
<body @if($businessProfile) style="background: {{ $businessBackground }} fixed" @endif>
<div class="shell">
    <aside class="sidebar">
        @php($homeRoute = auth()->user()?->role === 'client' ? 'client.dashboard' : 'dashboard')
        <a class="brand" href="{{ route($homeRoute) }}"><span class="brand-icon">@if($businessProfile?->logo_path)<img src="{{ asset($businessProfile->logo_path) }}" alt="Logo de {{ $businessProfile->name }}">@else{{ mb_substr($businessProfile?->name ?? 'Forja', 0, 1) }}@endif</span><span>{{ $businessProfile?->name ?? 'FORJA' }}</span></a>
        @auth
        <div class="gym-card"><small>{{ auth()->user()->role === 'client' ? 'MI GIMNASIO' : 'ESPACIO DE TRABAJO' }}</small><strong>{{ auth()->user()->gym?->name ?? 'Gimnasio' }}</strong>@if(auth()->user()->role !== 'client')<span>● {{ config('subscription_plans.'.auth()->user()->gym?->subscription_plan.'.name', 'Selecciona un plan') }}</span>@endif</div>
        @if(auth()->user()->role === 'client')
        <div class="nav-label">MI CUENTA</div>
        <nav class="nav nav-client">
            <a class="{{ request()->routeIs('client.dashboard') ? 'active' : '' }}" href="{{ route('client.dashboard') }}"><i>⌂</i>Inicio</a>
            <a class="{{ request()->routeIs('client.booking.*') ? 'active' : '' }}" href="{{ route('client.booking.create') }}"><i>◷</i>Reservar</a>
            <a href="{{ route('client.dashboard') }}#membresia"><i>◇</i>Membresía</a>
            <a href="{{ route('client.dashboard') }}#asistencias"><i>✓</i>Asistencias</a>
            <a href="{{ route('client.dashboard') }}#avisos"><i>♢</i>Avisos</a>
        </nav>
        <div class="account"><div class="avatar">{{ collect(explode(' ', auth()->user()->name))->map(fn ($part) => mb_substr($part, 0, 1))->take(2)->implode('') }}</div><div class="account-copy"><strong>{{ auth()->user()->name }}</strong><small>Miembro</small></div><form method="post" action="{{ route('logout') }}">@csrf<button class="logout" title="Cerrar sesión">↪</button></form></div>
        @else
        <div class="nav-label">GESTIÓN</div>
        <nav class="nav" data-tour="navigation">
            <a class="{{ request()->routeIs('dashboard') ? 'active' : '' }}" href="{{ route('dashboard') }}"><i>⌂</i>Inicio</a>
            <a class="{{ request()->routeIs('business.profile.*') ? 'active' : '' }}" href="{{ route('business.profile.edit') }}"><i>✦</i>Mi negocio</a>
            <a class="{{ request()->routeIs('members.*') ? 'active' : '' }}" href="{{ route('members.index') }}"><i>♙</i>Miembros</a>
            <a class="{{ request()->routeIs('employees.*') ? 'active' : '' }}" href="{{ route('employees.index') }}"><i>♧</i>Empleados</a>
            <a class="{{ request()->routeIs('plans.*') ? 'active' : '' }}" href="{{ route('plans.index') }}"><i>◇</i>Membresías</a>
            <a class="{{ request()->routeIs('routines.*') ? 'active' : '' }}" href="{{ route('routines.index') }}"><i>↗</i>Rutinas</a>
            <a class="{{ request()->routeIs('appointments.*') ? 'active' : '' }}" href="{{ route('appointments.index') }}"><i>◷</i>Citas</a>
            <a class="{{ request()->routeIs('check-ins.*') ? 'active' : '' }}" href="{{ route('check-ins.create') }}"><i>◷</i>Asistencia</a>
            <div class="nav-label nav-spaced">CUENTA</div>
            <a class="{{ request()->routeIs('subscription') ? 'active' : '' }}" href="{{ route('subscription') }}"><i>$</i>Suscripción</a>
        </nav>
        <div class="account"><div class="avatar">{{ collect(explode(' ', auth()->user()->name))->map(fn ($part) => mb_substr($part, 0, 1))->take(2)->implode('') }}</div><div class="account-copy"><strong>{{ auth()->user()->name }}</strong><small>Administrador</small></div><form method="post" action="{{ route('logout') }}">@csrf<button class="logout" title="Cerrar sesión">↪</button></form></div>
        @endif
        @endauth
    </aside>
    <main class="main">
        @auth
        @if(auth()->user()->role === 'client')
        <div class="topbar"><div>{{ auth()->user()->gym?->name }} <span>/ @yield('section', 'Mi cuenta')</span></div><time>{{ now()->locale('es_MX')->translatedFormat('l, j \d\e F \d\e Y') }}</time></div>
        @else
        @php($unreadNotificationCount = $businessProfile?->notifications()->whereNull('read_at')->count() ?? 0)
        <div class="topbar"><div>{{ auth()->user()->gym?->name }} <span>/ @yield('section', 'Inicio')</span></div><div class="topbar-actions"><a class="topbar-notifications" href="{{ route('notifications.index') }}" aria-label="Notificaciones">🔔 Notificaciones @if($unreadNotificationCount > 0)<span class="notification-badge">{{ $unreadNotificationCount }}</span>@endif</a><time>{{ now()->locale('es_MX')->translatedFormat('l, j \d\e F \d\e Y') }}</time></div></div>
        @endif
        @endauth
        @if (session('status'))<div class="flash">{{ session('status') }}</div>@endif
        @if ($errors->any())<div class="flash flash-error">{{ $errors->first() }}</div>@endif
        @yield('content')
    </main>
</div>
<script src="{{ asset('js/pwa.js') }}" defer></script>
<script src="{{ asset('js/confirm-changes.js') }}" defer></script>
@auth
<script src="{{ asset('firebase-config.js') }}"></script>
<script type="module" src="{{ asset('js/firebase-push.js') }}"></script>
@endauth
@if(request()->routeIs('dashboard'))
<script src="https://cdn.jsdelivr.net/npm/driver.js@1.14.0/dist/driver.js.iife.js" defer></script>
<script src="{{ asset('js/driver-tour.js') }}" defer></script>
@endif
</body>
</html>
