@extends('layouts.app')
@section('title', $employee->exists ? 'Editar empleado' : ($employee->type === 'trainer' ? 'Registrar entrenador' : 'Registrar personal de limpieza'))
@section('section','Empleados')
@section('content')
<header class="page-head"><div><div class="eyebrow">EQUIPO DEL GIMNASIO</div><h1>{{ $employee->exists ? 'Editar empleado' : ($employee->type === 'trainer' ? 'Registrar entrenador' : 'Registrar personal de limpieza') }}</h1><p>Registra los datos básicos y la asignación del empleado.</p></div></header>
<section class="panel form-panel"><form method="post" action="{{ $employee->exists ? route('employees.update',$employee) : route('employees.store') }}">@csrf @if($employee->exists)@method('PUT')@endif
<input type="hidden" name="type" value="{{ old('type',$employee->type) }}">
<div class="form-grid"><label>Nombre completo<input name="name" value="{{ old('name',$employee->name) }}" maxlength="160" required></label><label>Teléfono<input name="phone" value="{{ old('phone',$employee->phone) }}" maxlength="40"></label>
@if(old('type',$employee->type)==='trainer')<label class="field-wide">Especialidad<select name="specialty" required><option value="">Elige una especialidad</option>@foreach($specialties as $specialty)<option value="{{ $specialty }}" @selected(old('specialty',$employee->specialty)===$specialty)>{{ $specialty }}</option>@endforeach</select></label>
@else<label class="field-wide">Área o tarea asignada<input name="assignment" value="{{ old('assignment',$employee->assignment) }}" maxlength="160" placeholder="Ej. Vestidores, recepción, sala de pesas"></label>@endif
</div><div class="form-actions"><a class="button" href="{{ route('employees.index') }}">Cancelar</a><button class="button button-primary">{{ $employee->exists ? 'Guardar cambios' : 'Registrar empleado' }}</button></div>
</form></section>
@endsection
