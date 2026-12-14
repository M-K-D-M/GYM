@extends('layouts.app')
@section('title', 'Negocios disponibles')
@section('content')
<div class="auth-page">
    <section class="auth-story">
        <a class="brand" href="{{ route('login') }}"><span class="brand-icon">F</span><span>FORJA</span></a>
        <div><div class="eyebrow">ESPACIOS DE LA COMUNIDAD</div><h1>Encuentra tu<br><em>gimnasio.</em></h1><p>Selecciona el negocio donde tienes tu membresía para acceder a sus servicios, agenda y avisos.</p></div>
        <small>Para crear tu cuenta de miembro necesitas un código de acceso emitido por el gimnasio.</small>
    </section>
    <section class="auth-panel">
        <header class="page-head"><div><div class="eyebrow">DIRECTORIO</div><h1>Negocios disponibles</h1><p>Los gimnasios publican aquí sus servicios.</p></div></header>
        @if($gyms->isEmpty())
            <div class="empty">Aún no hay gimnasios con miembros registrados.</div>
        @else
            <div class="client-directory-grid">
                @foreach($gyms as $gym)
                    <article class="client-directory-card" style="--gym-accent: {{ $gym->brand_primary ?? '#b8f36b' }}">
                        <div class="client-directory-brand">
                            @if($gym->logo_path)
                                <img class="client-directory-logo" src="{{ asset($gym->logo_path) }}" alt="Logo de {{ $gym->name }}">
                            @else
                                <span class="client-directory-logo" aria-hidden="true">{{ mb_substr($gym->name, 0, 1) }}</span>
                            @endif
                            <div><h2>{{ $gym->name }}</h2><p>{{ $gym->address ?: 'Gimnasio en Forja' }}</p></div>
                        </div>
                        @if($gym->phone)<p>Contacto: {{ $gym->phone }}</p>@endif
                        @php($services = collect($gym->services ?? [])->take(3))
                        @if($services->isNotEmpty())<div class="client-directory-services">@foreach($services as $service)<span>{{ $service['name'] }}</span>@endforeach</div>@endif
                        <div class="client-directory-actions">
                            <a class="button button-primary" href="{{ route('login', ['tipo' => 'cliente', 'negocio' => $gym->slug]) }}">Ya tengo cuenta</a>
                            <a class="button" href="{{ route('client.register', ['negocio' => $gym->slug]) }}">Crear cuenta con código</a>
                        </div>
                    </article>
                @endforeach
            </div>
        @endif
        <div class="auth-switch"><a href="{{ route('register') }}">¿Tienes un gimnasio? Regístralo</a></div>
    </section>
</div>
@endsection
