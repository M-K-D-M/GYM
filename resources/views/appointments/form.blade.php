@extends('layouts.app')
@section('title','Nueva cita')
@section('section','Citas')
@section('content')
<header class="page-head"><div><div class="eyebrow">AGENDA</div><h1>Crear cita</h1><p>Selecciona el miembro, agrega sus servicios y revisa el total.</p></div></header>

<section class="panel form-panel appointment-panel"><form method="post" action="{{ route('appointments.store') }}" data-appointment-form>@csrf
    <div class="form-grid">
        <label class="field-wide">Miembro<select name="member_id" data-appointment-member required><option value="">Selecciona un miembro</option>@foreach($members as $member)<option value="{{ $member->id }}" @selected(old('member_id')==$member->id)>{{ $member->name }}{{ $member->phone ? ' · '.$member->phone : '' }}</option>@endforeach</select></label>
        <label class="field-wide">Entrenador (opcional)<select name="employee_id"><option value="">Sin asignar</option>@foreach($trainers as $trainer)<option value="{{ $trainer->id }}" @selected(old('employee_id')==$trainer->id)>{{ $trainer->name }} · {{ $trainer->specialty }}</option>@endforeach</select></label>
        <label class="field-wide">Servicio<select data-appointment-service-select disabled><option value="">Selecciona un servicio</option>@foreach($services as $index => $service)<option value="{{ $index }}" data-name="{{ $service['name'] }}" data-duration="{{ $service['duration_minutes'] ?? 0 }}" data-price="{{ $service['price'] ?? 0 }}">{{ $service['name'] }} · {{ $service['duration_minutes'] ?? 0 }} min · ${{ number_format($service['price'] ?? 0,2) }}</option>@endforeach</select></label>
        <label>Fecha de inicio<input type="date" name="appointment_date" min="{{ today()->toDateString() }}" value="{{ old('appointment_date', today()->toDateString()) }}" data-appointment-date disabled required></label>
        <label>Hora de inicio<input type="time" name="start_time" value="{{ old('start_time','09:00') }}" data-appointment-start disabled required></label>
        <label class="appointment-end-field">Hora de fin<input type="time" value="" data-appointment-end-time readonly></label>
        <div class="appointment-add-wrap"><button class="button" type="button" data-appointment-add disabled>＋ Agregar</button></div>
    </div>

    <section class="appointment-cart"><div class="panel-head"><h2>Servicios agregados</h2><span data-appointment-count>0</span></div>
        <div class="appointment-cart-items" data-appointment-items><div class="empty">Elige un miembro y agrega servicios para armar la cita.</div></div>
        <div data-appointment-hidden-items></div>
    </section>
    <script type="application/json" data-initial-service-ids>@json(array_map('intval', old('service_ids', [])))</script>

    <div class="appointment-checkout"><span>Total de la cita</span><strong data-appointment-total>$0.00</strong></div>
    @if(empty($members))<p class="form-note">Primero registra un miembro para poder crear una cita.</p>@endif
    @if(empty($services))<p class="form-note">Primero agrega servicios y sus precios en Mi negocio.</p>@endif
    <div class="form-actions"><a class="button" href="{{ route('appointments.index') }}">Cancelar</a><button class="button button-primary" data-appointment-pay disabled>Pagar</button></div>
</form></section>
<script src="{{ asset('js/appointments.js') }}" defer></script>
@endsection
