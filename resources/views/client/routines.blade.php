@extends('layouts.app')
@section('title', 'Rutinas')
@section('section', 'Rutinas')
@section('content')
<header class="page-head">
    <div><div class="eyebrow">ENTRENAMIENTO · {{ mb_strtoupper($member->gym->name) }}</div><h1>Rutinas</h1><p>Consulta las rutinas generales del gimnasio y las que te asignaron.</p></div>
</header>

<section class="client-routine-section">
    <div class="panel-head"><h2>Rutinas del gimnasio</h2><span>{{ $gymRoutines->count() }}</span></div>
    @if($gymRoutines->isEmpty())
        <div class="panel empty">El gimnasio todavía no ha publicado rutinas generales.</div>
    @else
        <div class="client-routine-grid">
            @foreach($gymRoutines as $routine)
                <article class="panel client-routine-card">
                    <h3>{{ $routine->name }}</h3>
                    @php($routineExercises = preg_split('/\R+/', trim($routine->description ?? '')))
                    <details class="routine-details">
                        <summary class="button button-small">Ver rutina</summary>
                        <ul class="routine-exercises">
                            @foreach($routineExercises as $exercise)
                                @php($exercise = preg_replace('/^\s*(?:[-*•]|\d+[.)])\s*/u', '', trim($exercise)))
                                @if($exercise !== '')<li>{{ $exercise }}</li>@endif
                            @endforeach
                        </ul>
                    </details>
                    <small>Rutina general del gimnasio</small>
                </article>
            @endforeach
        </div>
    @endif
</section>

<section class="client-routine-section">
    <div class="panel-head"><h2>Mis rutinas</h2><span>{{ $myRoutines->count() }}</span></div>
    @if($myRoutines->isEmpty())
        <div class="panel empty">Todavía no tienes rutinas asignadas.</div>
    @else
        <div class="client-routine-grid">
            @foreach($myRoutines as $routine)
                <article class="panel client-routine-card">
                    <h3>{{ $routine->name }}</h3>
                    @php($routineExercises = preg_split('/\R+/', trim($routine->description ?? '')))
                    <details class="routine-details">
                        <summary class="button button-small">Ver rutina</summary>
                        <ul class="routine-exercises">
                            @foreach($routineExercises as $exercise)
                                @php($exercise = preg_replace('/^\s*(?:[-*•]|\d+[.)])\s*/u', '', trim($exercise)))
                                @if($exercise !== '')<li>{{ $exercise }}</li>@endif
                            @endforeach
                        </ul>
                    </details>
                    @if($routine->coach)<small>Entrenador: {{ $routine->coach }}</small>@endif
                </article>
            @endforeach
        </div>
    @endif
</section>
@endsection
