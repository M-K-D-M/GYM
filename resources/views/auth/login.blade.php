@extends('layouts.app')
@section('title', 'Iniciar sesión')
@section('content')
<div class="auth-page">
    <section class="auth-story"><a class="brand" href="/"><span class="brand-icon">F</span><span>FORJA</span></a><div><div class="eyebrow">OPERACIÓN SIMPLE. GIMNASIOS MÁS FUERTES.</div><h1>Tu gimnasio.<br><em>Tu espacio.</em></h1><p>Miembros, membresías y rutinas en un solo lugar, diseñado para crecer contigo.</p></div><small>Gestión para gimnasios independientes y cadenas.</small></section>
    <section class="auth-panel">
        <div class="auth-form" data-auth-tabs data-default-tab="{{ old('account_type', $authTab ?? 'owner') }}">
            <div class="auth-tabs" role="tablist" aria-label="Tipo de cuenta">
                <button type="button" role="tab" aria-selected="true" aria-controls="login-owner" data-auth-tab="owner">Dueño</button>
                <button type="button" role="tab" aria-selected="false" aria-controls="login-client" data-auth-tab="client">Miembro</button>
            </div>
            <section id="login-owner" role="tabpanel" data-auth-panel="owner">
                <form class="auth-form-inner" method="post" action="{{ route('login') }}">@csrf<input type="hidden" name="account_type" value="owner"><div class="eyebrow">ACCESO DE ADMINISTRACIÓN</div><h2>Inicia sesión como dueño</h2><p>Entra al panel privado de tu gimnasio.</p><label>Correo electrónico<input type="email" name="email" value="{{ old('email') }}" required autocomplete="email"></label><label>Contraseña<input type="password" name="password" required autocomplete="current-password"></label><label class="check"><input type="checkbox" name="remember"> Mantener sesión iniciada</label><button class="button button-primary">Entrar como dueño</button><div class="auth-switch">¿Aún no registras tu negocio? <a href="{{ route('register') }}">Crear cuenta de dueño</a></div></form>
            </section>
            <section id="login-client" role="tabpanel" data-auth-panel="client" hidden>
                <form class="auth-form-inner" method="post" action="{{ route('login') }}">@csrf<input type="hidden" name="account_type" value="client"><div class="eyebrow">PORTAL DE MIEMBROS</div><h2>Inicia sesión como miembro</h2><p>Selecciona tu gimnasio para abrir tu espacio personalizado.</p><label>Gimnasio<select name="gym_slug" required><option value="">Selecciona tu gimnasio</option>@foreach($clientGyms as $gym)<option value="{{ $gym->slug }}" @selected($selectedGym===$gym->slug)>{{ $gym->name }}</option>@endforeach</select></label><label>Correo electrónico<input type="email" name="email" value="{{ old('email') }}" required autocomplete="email"></label><label>Contraseña<input type="password" name="password" required autocomplete="current-password"></label><button class="button button-primary">Entrar como miembro</button><div class="auth-switch">¿No encuentras tu gimnasio? <a href="{{ route('business-directory.index') }}">Ver negocios</a></div><div class="auth-switch">¿Tienes un código de acceso? <a href="{{ route('client.register') }}">Crear cuenta de miembro</a></div></form>
            </section>
        </div>
    </section>
</div>
<script src="{{ asset('js/auth-tabs.js') }}" defer></script>
@endsection
