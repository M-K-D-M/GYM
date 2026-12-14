@extends('layouts.app')
@section('title', 'Reservar servicio')
@section('section', 'Reservar')
@section('content')
<header class="page-head"><div><div class="eyebrow">AGENDA DE {{ mb_strtoupper($member->gym->name) }}</div><h1>Reservar servicio</h1><p>Elige un servicio, horario y entrenador disponible. La cita se confirma al guardarla.</p></div></header>
<section class="panel form-panel client-booking-panel"><form method="post" action="{{ route('client.booking.store') }}" data-client-booking data-trainers-url="{{ route('client.booking.trainers') }}">@csrf
    <div class="form-grid">
        <label class="field-wide">Servicio<select name="service_id" data-client-service required><option value="">Selecciona un servicio</option>@foreach($services as $index => $service)<option value="{{ $index }}" data-duration="{{ $service['duration_minutes'] ?? 0 }}" data-price="{{ $service['price'] ?? 0 }}" @selected(old('service_id')==$index)>{{ $service['name'] }} · {{ $service['duration_minutes'] }} min · ${{ number_format($service['price'],2) }}</option>@endforeach</select></label>
        <label>Fecha<input type="date" name="appointment_date" min="{{ today()->toDateString() }}" value="{{ old('appointment_date', today()->toDateString()) }}" data-client-date required></label>
        <label>Hora de inicio<input type="time" name="start_time" value="{{ old('start_time','09:00') }}" data-client-time required></label>
        <label>Entrenador disponible<select name="employee_id" data-client-trainer @required($trainers->isNotEmpty())><option value="">{{ $trainers->isNotEmpty() ? 'Elige fecha, hora y servicio' : 'No se requiere entrenador' }}</option></select><small data-client-availability role="status">{{ $trainers->isNotEmpty() ? 'Elige servicio, fecha y hora para consultar disponibilidad.' : 'El gimnasio no tiene entrenadores registrados.' }}</small></label>
        <div class="client-booking-total"><span>Precio del servicio</span><strong data-client-price>—</strong></div>
    </div>
    @if(empty($services))<p class="form-note">El gimnasio aún no ha publicado servicios para reservar.</p>@endif
    <p class="form-note">La cita queda agendada al instante. El pago se realiza directamente con el gimnasio.</p>
    <div class="form-actions"><a class="button" href="{{ route('client.dashboard') }}">Volver</a><button class="button button-primary" @disabled(empty($services))>Confirmar cita</button></div>
</form></section>
<script src="{{ asset('js/client-availability.js') }}" defer></script>
@endsection
