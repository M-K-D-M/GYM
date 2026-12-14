@extends('layouts.app')
@section('title','Citas')
@section('section','Citas')
@section('content')
<header class="page-head"><div><div class="eyebrow">AGENDA DEL NEGOCIO</div><h1>Citas</h1><p>Consulta las citas de tus miembros y los servicios reservados.</p></div><a class="button button-primary" href="{{ route('appointments.create') }}">＋ Nueva cita</a></header>
<section class="panel"><div class="panel-head"><h2>{{ $appointments->total() }} citas</h2></div>
    @if($appointments->isEmpty())
        <div class="empty">Todavía no hay citas registradas. <a href="{{ route('appointments.create') }}">Agendar la primera →</a></div>
    @else
        <div class="table-wrap"><table><thead><tr><th>Fecha y horario</th><th>Miembro</th><th>Servicios</th><th>Entrenador</th><th>Duración total</th><th>Costo total</th><th>Pago</th><th>Estado</th><th></th></tr></thead><tbody>
            @foreach($appointments as $appointment)
                <tr>
                    <td>{{ $appointment->starts_at->format('d/m/Y') }}<small class="appointment-time">{{ $appointment->starts_at->format('H:i') }}–{{ $appointment->ends_at->format('H:i') }}</small></td>
                    <td>{{ $appointment->member->name }}</td>
                    <td><ul class="appointment-service-details">
                        @php($serviceCursor = $appointment->starts_at->copy())
                        @foreach($appointment->services as $service)
                            @php($serviceEnd = $serviceCursor->copy()->addMinutes($service->duration_minutes))
                            <li><span><strong>{{ $service->name }}</strong><small>{{ $service->duration_minutes }} min · {{ $serviceCursor->format('H:i') }}–{{ $serviceEnd->format('H:i') }}</small></span><b>${{ number_format($service->price,2) }}</b></li>
                            @php($serviceCursor = $serviceEnd)
                        @endforeach
                    </ul></td>
                    <td>{{ $appointment->employee?->name ?? '—' }}</td>
                    <td>{{ $appointment->services->sum('duration_minutes') }} min</td>
                    <td>${{ number_format($appointment->total_cost,2) }}</td>
                    <td><span class="pill">{{ $appointment->payment_status === 'paid' ? 'Pagado' : 'Pendiente' }}</span></td>
                    <td><span class="pill {{ $appointment->status === 'attended' ? 'pill-green' : ($appointment->status === 'cancelled' ? 'pill-red' : '') }}">{{ $appointment->status === 'attended' ? 'Atendida' : ($appointment->status === 'cancelled' ? 'Cancelada' : 'Agendada') }}</span>@if($appointment->status === 'scheduled')<form method="post" action="{{ route('appointments.attend',$appointment) }}" data-confirm-message="¿Marcar esta cita como atendida?">@csrf @method('PATCH')<button class="button button-small">Atendida</button></form>@endif</td>
                    <td><form method="post" action="{{ route('appointments.destroy',$appointment) }}" data-confirm-message="¿Estás seguro de que deseas cancelar esta cita? También se eliminarán sus servicios.">@csrf @method('DELETE')<button class="button button-small button-danger">Cancelar</button></form></td>
                </tr>
            @endforeach
        </tbody></table></div>
        <div class="pagination">{{ $appointments->links() }}</div>
    @endif
</section>
@endsection
