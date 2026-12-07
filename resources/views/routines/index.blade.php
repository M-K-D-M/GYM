@extends('layouts.app')@section('title','Rutinas')@section('section','Rutinas')
@section('content')<header class="page-head"><div><div class="eyebrow">ENTRENAMIENTO</div><h1>Rutinas</h1><p>Crea entrenamientos y asígnalos a los miembros de tu gimnasio.</p></div><a class="button button-primary" href="{{ route('routines.create') }}">＋ Nueva rutina</a></header><div class="cards-grid">@forelse($routines as $routine)<article class="panel"><div class="panel-head"><h2>{{ $routine->name }}</h2><a class="button button-small" href="{{ route('routines.edit',$routine) }}">Editar</a></div>
    @php($routineExercises = preg_split('/\R+/', trim($routine->description)))
    <details class="routine-details">
        <summary class="button button-small">Ver rutina</summary>
        <ul class="routine-exercises">
            @foreach($routineExercises as $exercise)
                @php($exercise = preg_replace('/^\s*(?:[-*•]|\d+[.)])\s*/u', '', trim($exercise)))
                @if($exercise !== '')<li>{{ $exercise }}</li>@endif
            @endforeach
        </ul>
    </details>
    @if(!$routine->member && !$routine->coach)
        <div class="routine-foot">Rutina general</div>
    @else
        <div class="routine-foot">
            @if($routine->member)Asignada a miembro <strong>{{ $routine->member->name }}</strong>@endif
            @if($routine->coach)@if($routine->member) · @endif Entrenador <strong>{{ $routine->coach }}</strong>@endif
        </div>
    @endif
    <form method="post" action="{{ route('routines.destroy',$routine) }}">@csrf @method('DELETE')<button class="button button-small button-danger">Eliminar rutina</button></form></article>@empty<div class="panel empty">Aún no hay rutinas para mostrar.</div>@endforelse</div><div class="pagination">{{ $routines->links() }}</div>@endsection
