@extends('layouts.app')
@section('title', 'Personaliza tu negocio')
@section('section', 'Mi negocio')
@section('content')
@php($services = old('services', $gym->services ?? []))
<header class="page-head"><div><div class="eyebrow">PASO 1 · IDENTIDAD DEL NEGOCIO</div><h1>Hazlo tuyo</h1><p>Personaliza cómo se ve tu gimnasio y define lo que ofreces.</p></div><span class="setup-step">Tu cuenta ya está creada</span></header>

<form class="business-setup-form" method="post" action="{{ route('business.profile.update') }}" enctype="multipart/form-data">
    @csrf
    @method('PUT')
    <section class="panel business-setup-section">
        <div class="setup-section-heading"><span>01</span><div><h2>Identidad visual</h2><p>El nombre y los colores aparecerán en tu espacio de trabajo.</p></div></div>
        <div class="form-grid">
            <label class="field-wide">Nombre comercial<input name="name" value="{{ old('name', $gym->name) }}" maxlength="160" required></label>
            <label class="field-wide">Logotipo <small>PNG, JPG o WebP · máximo 2 MB</small><input type="file" name="logo" accept="image/png,image/jpeg,image/webp" data-logo-input></label>
            @if($gym->logo_path)<div class="field-wide logo-preview"><img src="{{ asset($gym->logo_path) }}" alt="Logotipo actual" data-logo-preview><span>Logotipo actual</span></div>@else<div class="field-wide logo-preview" data-logo-preview-container hidden></div>@endif
            <label class="color-field">Color principal <span><input type="color" name="brand_primary" value="{{ old('brand_primary', $gym->brand_primary ?? '#b6f36a') }}" aria-label="Color principal"><code>{{ old('brand_primary', $gym->brand_primary ?? '#b6f36a') }}</code></span></label>
            <label class="color-field">Color de la barra lateral <span><input type="color" name="brand_sidebar" value="{{ old('brand_sidebar', $gym->brand_sidebar ?? '#131815') }}" aria-label="Color de la barra lateral"><code>{{ old('brand_sidebar', $gym->brand_sidebar ?? '#131815') }}</code></span></label>
            <label class="color-field">Fondo de la página <small>Color sólido o primer color del difuminado.</small><span><input type="color" name="brand_background" value="{{ old('brand_background', $gym->brand_background ?? '#101411') }}" aria-label="Fondo de la página"><code>{{ old('brand_background', $gym->brand_background ?? '#101411') }}</code></span></label>
            <label class="color-field">Color final del difuminado <small>Se usa cuando eliges el fondo difuminado.</small><span><input type="color" name="brand_background_secondary" value="{{ old('brand_background_secondary', $gym->brand_background_secondary ?? '#293a27') }}" aria-label="Color final del difuminado"><code>{{ old('brand_background_secondary', $gym->brand_background_secondary ?? '#293a27') }}</code></span></label>
            <label>Estilo del fondo<select name="background_mode" data-background-mode><option value="solid" @selected(old('background_mode', $gym->background_mode ?? 'solid') === 'solid')>Color sólido</option><option value="gradient" @selected(old('background_mode', $gym->background_mode ?? 'solid') === 'gradient')>Difuminado</option></select></label>
        </div>
    </section>

    <section class="panel business-setup-section">
        <div class="setup-section-heading"><span>02</span><div><h2>Servicios y precios</h2><p>Agrega las clases, servicios o productos que ofrece tu negocio.</p></div></div>
        <div class="service-list" data-service-list>
            @foreach($services as $index => $service)
                <div class="service-row">
                    <label>Servicio<input name="services[{{ $index }}][name]" value="{{ $service['name'] ?? '' }}" placeholder="Ej. Entrenamiento libre" maxlength="120" required></label>
                    <label>Precio (MXN)<input type="number" name="services[{{ $index }}][price]" value="{{ $service['price'] ?? '' }}" min="0" max="1000000" step="0.01" placeholder="0.00" required></label>
                    <label>Duración (minutos)<input type="number" name="services[{{ $index }}][duration_minutes]" value="{{ $service['duration_minutes'] ?? 60 }}" min="5" max="480" step="5" required></label>
                    <button class="button button-small service-remove" type="button" data-remove-service aria-label="Quitar servicio">×</button>
                </div>
            @endforeach
        </div>
        <button class="button" type="button" data-add-service>＋ Agregar servicio</button>
    </section>

    <section class="panel business-setup-section">
        <div class="setup-section-heading"><span>03</span><div><h2>Horario de atención</h2><p>Indica cuándo pueden visitarte o agendar.</p></div></div>
        <div class="hours-grid">
            @foreach($days as $key => $label)
                @php($dayHours = $openingHours[$key])
                <div class="hours-row" data-hours-row>
                    <strong>{{ $label }}</strong>
                    <label class="hours-time"><span class="visually-hidden">Abre {{ strtolower($label) }}</span><input type="time" name="opening_hours[{{ $key }}][opens_at]" value="{{ old("opening_hours.$key.opens_at", $dayHours['opens_at']) }}" @disabled(old("opening_hours.$key.closed", $dayHours['closed']))></label>
                    <span class="hours-separator">a</span>
                    <label class="hours-time"><span class="visually-hidden">Cierra {{ strtolower($label) }}</span><input type="time" name="opening_hours[{{ $key }}][closes_at]" value="{{ old("opening_hours.$key.closes_at", $dayHours['closes_at']) }}" @disabled(old("opening_hours.$key.closed", $dayHours['closed']))></label>
                    <label class="hours-closed"><input type="checkbox" name="opening_hours[{{ $key }}][closed]" value="1" data-closed-toggle @checked(old("opening_hours.$key.closed", $dayHours['closed']))> Cerrado</label>
                </div>
            @endforeach
        </div>
    </section>

    <section class="panel business-setup-section">
        <div class="setup-section-heading"><span>04</span><div><h2>Puntos y beneficios</h2><p>Los miembros suman puntos cada vez que registran su asistencia.</p></div></div>
        <div class="form-grid">
            <label>Puntos por visita<input type="number" name="points_per_visit" value="{{ old('points_per_visit', $gym->points_per_visit ?? 1) }}" min="1" max="100" required></label>
            <label>Puntos para obtener un beneficio<input type="number" name="reward_points_threshold" value="{{ old('reward_points_threshold', $gym->reward_points_threshold ?? 10) }}" min="1" max="10000" required></label>
            <label class="field-wide">Beneficio que se muestra a los miembros<input name="reward_description" value="{{ old('reward_description', $gym->reward_description ?? 'Beneficio especial del gimnasio') }}" maxlength="160" required></label>
        </div>
    </section>

    <div class="business-setup-actions"><a class="button" href="{{ route('subscription.choose') }}">Configurar después</a><button class="button button-primary">Guardar y continuar a mi plan →</button></div>
</form>
<script src="{{ asset('js/business-setup.js') }}" defer></script>
@endsection
