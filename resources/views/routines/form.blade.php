@extends('layouts.app')@section('title',$routine?'Editar rutina':'Nueva rutina')@section('section','Rutinas')
@php($selectedTrainerId = old('trainer_id', $trainers->firstWhere('name', $routine?->coach)?->id))
@section('content')
<header class="page-head"><div><div class="eyebrow">ENTRENAMIENTO</div><h1>{{ $routine ? 'Editar rutina' : 'Nueva rutina' }}</h1><p>Los detalles del entrenamiento son visibles dentro de tu gimnasio.</p></div></header>
<section class="panel form-panel">
    <form method="post" action="{{ $routine ? route('routines.update', $routine) : route('routines.store') }}">
        @csrf
        @if($routine)@method('PUT')@endif
        <div class="form-grid">
            <label>Nombre de la rutina<input name="name" value="{{ old('name', $routine?->name) }}" required></label>
            <label>Miembro
                <select name="member_id" data-routine-member>
                    <option value="">Rutina general (sin miembro)</option>
                    @foreach($members as $member)
                        <option value="{{ $member->id }}" data-vip="{{ str_contains(mb_strtolower($member->plan?->name ?? ''), 'vip') ? 'true' : 'false' }}" @selected(old('member_id', $routine?->member_id) == $member->id)>{{ $member->name }}</option>
                    @endforeach
                </select>
            </label>
            <label class="field-wide" data-routine-coach-field hidden>Entrenador
                <select name="trainer_id" data-routine-coach>
                    <option value="">Sin entrenador</option>
                    @foreach($trainers as $trainer)
                        <option value="{{ $trainer->id }}" @selected((string) $selectedTrainerId === (string) $trainer->id)>{{ $trainer->name }} · {{ $trainer->specialty }}</option>
                    @endforeach
                </select>
            </label>
            <label class="field-wide">Ejercicios e indicaciones<textarea name="description" rows="8" required>{{ old('description', $routine?->description) }}</textarea></label>
        </div>
        <div class="form-actions"><a class="button" href="{{ route('routines.index') }}">Cancelar</a><button class="button button-primary">Guardar rutina</button></div>
    </form>
</section>
<script src="{{ asset('js/routines.js') }}" defer></script>
@endsection
