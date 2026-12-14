@extends('layouts.app')
@section('title', 'Crear cuenta de miembro')
@section('content')
<div class="auth-page">
    <section class="auth-story"><a class="brand" href="/"><span class="brand-icon">F</span><span>FORJA</span></a><div><div class="eyebrow">TU GIMNASIO, EN TU BOLSILLO</div><h1>Entrena.<br><em>Agenda.</em></h1><p>Consulta tu membresía, revisa tus asistencias y reserva servicios desde tu cuenta.</p></div><small>Acceso para miembros registrados en su gimnasio.</small></section>
    <section class="auth-panel"><form class="auth-form" method="post" action="{{ route('client.register') }}">
        @csrf<div class="eyebrow">PORTAL DE MIEMBROS</div><h2>Crea tu cuenta</h2><p>Pide al personal del gimnasio tu código de acceso y su identificador.</p>
        <label>Identificador del gimnasio<input name="gym_slug" value="{{ old('gym_slug') }}" required autocomplete="organization"></label>
        <label>Código de acceso<input name="access_code" value="{{ old('access_code') }}" required autocomplete="one-time-code"></label>
        <label>Correo electrónico<input type="email" name="email" value="{{ old('email') }}" required autocomplete="email"></label>
        <label>Contraseña <small>Mínimo 10 caracteres</small><input type="password" name="password" required autocomplete="new-password"></label>
        <label>Confirma la contraseña<input type="password" name="password_confirmation" required autocomplete="new-password"></label>
        <button class="button button-primary">Crear cuenta</button>
        <div class="auth-switch">¿Ya tienes cuenta? <a href="{{ route('login') }}">Inicia sesión</a></div>
    </form></section>
</div>
@endsection
