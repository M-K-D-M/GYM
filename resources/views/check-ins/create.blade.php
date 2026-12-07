@extends('layouts.app')
@section('title','Asistencia')
@section('section','Asistencia')
@section('content')
<header class="page-head"><div><div class="eyebrow">CONTROL DE ACCESO</div><h1>Asistencia</h1><p>Registra la entrada de un miembro a tu gimnasio.</p></div></header>
<section class="panel form-panel narrow"><form method="post" action="{{ route('check-ins.store') }}">@csrf<label>Selecciona al miembro<select name="member_id" required>@foreach($members as $member)<option value="{{ $member->id }}">{{ $member->name }} · {{ $member->expires_at && $member->expires_at->isPast() ? 'Membresía vencida' : 'Activo' }}</option>@endforeach</select></label><p class="form-note">La asistencia queda guardada en el historial privado de este gimnasio.</p><div class="form-actions"><a class="button" href="{{ route('dashboard') }}">Cancelar</a><button class="button button-primary" @disabled($members->isEmpty())>Registrar entrada</button></div></form>@if($members->isEmpty())<div class="empty">Primero registra un miembro.</div>@endif</section>
<section class="panel future-attendance"><div class="eyebrow">PRÓXIMA FUNCIÓN</div><h2>Futura asistencia automática</h2><p>Esta sección queda preparada para una siguiente etapa: registrar o recordar asistencias recurrentes automáticamente.</p><span class="pill">En preparación</span></section>
@endsection
