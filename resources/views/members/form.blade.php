@extends('layouts.app')
@section('title', $member->exists ? 'Editar miembro' : 'Nuevo miembro')
@section('section','Miembros')
@section('content')
<header class="page-head"><div><div class="eyebrow">MIEMBROS</div><h1>{{ $member->exists ? 'Editar miembro' : 'Registrar miembro' }}</h1><p>Los datos quedarán guardados solo en este gimnasio.</p></div></header>
<section class="panel form-panel"><form method="post" action="{{ $member->exists ? route('members.update',$member) : route('members.store') }}">@csrf @if($member->exists)@method('PUT')@endif
<div class="form-grid">
<label>Nombre completo<input name="name" value="{{ old('name',$member->name) }}" required maxlength="160"></label>
<label>Teléfono<input name="phone" value="{{ old('phone',$member->phone) }}"></label>
<label>Membresía<select name="plan_id" data-member-plan><option value="">Sin plan</option>@foreach($plans as $plan)<option value="{{ $plan->id }}" data-duration-days="{{ $plan->duration_days }}" data-vip="{{ str_contains(mb_strtolower($plan->name), 'vip') ? '1' : '0' }}" @selected(old('plan_id',$member->plan_id)==$plan->id)>{{ $plan->name }} · ${{ number_format($plan->price,2) }} ({{ $plan->duration_days }} días)</option>@endforeach</select></label>
<div class="field-wide trainer-assignment" data-trainer-field hidden><label>Entrenador para membresía VIP<select name="trainer_id" data-trainer-select><option value="">Sin asignar</option>@foreach($trainers as $trainer)<option value="{{ $trainer->id }}" @selected((string)old('trainer_id',$member->trainer_id)==(string)$trainer->id)>{{ $trainer->name }} · {{ $trainer->specialty }}</option>@endforeach</select></label>@if($trainers->isEmpty())<small>No hay entrenadores registrados. Agrega uno desde Empleados.</small>@endif</div>
<label>Fecha de registro<input type="date" value="{{ old('started_at',$member->started_at?->format('Y-m-d') ?? $member->created_at?->format('Y-m-d') ?? today()->format('Y-m-d')) }}" readonly></label>
<label>Vigencia<input type="date" value="{{ old('expires_at',$member->expires_at?->format('Y-m-d')) }}" data-member-expires-at readonly></label>
<label class="field-wide">Lesiones<textarea name="injuries" rows="4" maxlength="5000" placeholder="Describe las lesiones que el entrenador debe considerar">{{ old('injuries',$member->injuries) }}</textarea></label>
</div><div class="form-actions"><a class="button" href="{{ route('members.index') }}">Cancelar</a><button class="button button-primary">{{ $member->exists ? 'Guardar cambios' : 'Registrar miembro' }}</button></div>
</form></section>
<script src="{{ asset('js/member-form.js') }}" defer></script>
@endsection
