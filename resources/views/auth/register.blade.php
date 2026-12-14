@extends('layouts.app')
@section('title', 'Registro')
@section('content')
<div class="auth-page">
    <section class="auth-story"><a class="brand" href="/"><span class="brand-icon">F</span><span>FORJA</span></a><div><div class="eyebrow">TU ESPACIO EN FORJA</div><h1>Empieza con<br><em>tu gimnasio.</em></h1><p>Elige el tipo de cuenta y accede únicamente a sus herramientas.</p></div><small>Espacios privados para gimnasios y sus miembros.</small></section>
    <section class="auth-panel">
        <div class="auth-form" data-auth-tabs data-default-tab="{{ old('account_type', $authTab ?? 'owner') }}">
            <div class="auth-tabs" role="tablist" aria-label="Tipo de registro">
                <button type="button" role="tab" aria-selected="true" aria-controls="register-owner" data-auth-tab="owner">Dueño</button>
                <button type="button" role="tab" aria-selected="false" aria-controls="register-client" data-auth-tab="client">Miembro</button>
            </div>
            <section id="register-owner" role="tabpanel" data-auth-panel="owner">
                <form class="auth-form-inner" method="post" action="{{ route('register') }}">@csrf<input type="hidden" name="account_type" value="owner"><div class="eyebrow">NUEVA CUENTA DE NEGOCIO</div><h2>Registra tu gimnasio</h2><p>Después de crear la cuenta, elige un plan para continuar.</p><label>Tu nombre<input name="owner_name" value="{{ old('owner_name') }}" required autocomplete="name"></label><label>Nombre del gimnasio<input name="gym_name" value="{{ old('gym_name') }}" required autocomplete="organization"></label><label>Correo electrónico<input type="email" name="email" value="{{ old('email') }}" required autocomplete="email"></label><label>Contraseña<input type="password" name="password" required minlength="10" autocomplete="new-password"><small>Usa al menos 10 caracteres.</small></label><label>Confirma la contraseña<input type="password" name="password_confirmation" required autocomplete="new-password"></label><button class="button button-primary">Crear cuenta y elegir plan</button><div class="auth-switch">¿Ya tienes cuenta? <a href="{{ route('login', ['tipo' => 'dueno']) }}">Inicia sesión</a></div></form>
            </section>
            <section id="register-client" role="tabpanel" data-auth-panel="client" hidden>
                <form class="auth-form-inner" method="post" action="{{ route('client.register') }}">@csrf<div class="eyebrow">CUENTA DE MIEMBRO</div><h2>Vincula tu membresía</h2><p>Elige tu gimnasio y solicita en recepción un código de acceso de un solo uso.</p><label>Gimnasio<select name="gym_slug" required><option value="">Selecciona tu gimnasio</option>@foreach($clientGyms as $gym)<option value="{{ $gym->slug }}" @selected($selectedGym===$gym->slug)>{{ $gym->name }}</option>@endforeach</select></label><label>Código de acceso<input name="access_code" required autocomplete="one-time-code"></label><label>Correo electrónico<input type="email" name="email" value="{{ old('email') }}" required autocomplete="email"></label><label>Contraseña<input type="password" name="password" required minlength="10" autocomplete="new-password"><small>Mínimo 10 caracteres.</small></label><label>Confirma la contraseña<input type="password" name="password_confirmation" required autocomplete="new-password"></label><button class="button button-primary">Crear cuenta de miembro</button><div class="auth-switch">¿No encuentras tu gimnasio? <a href="{{ route('business-directory.index') }}">Ver negocios</a></div><div class="auth-switch">¿Ya tienes cuenta? <a href="{{ route('login', ['tipo' => 'cliente']) }}">Inicia sesión</a></div></form>
            </section>
        </div>
    </section>
</div>
<script src="{{ asset('js/auth-tabs.js') }}" defer></script>
@endsection
