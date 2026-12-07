@extends('layouts.app')
@section('title', 'Notificaciones')
@section('section', 'Notificaciones')
@section('content')
<header class="page-head">
    <div><div class="eyebrow">AVISOS DEL GIMNASIO</div><h1>Notificaciones</h1><p>Pagos pendientes y membresías próximas a vencer.</p></div>
    @if($unreadCount > 0)
        <form method="post" action="{{ route('notifications.read-all') }}">@csrf<button class="button">Marcar todas como leídas</button></form>
    @endif
</header>
<div class="notification-list">
    @forelse($notifications as $notification)
        <article class="panel notification-card {{ $notification->read_at ? '' : 'notification-unread' }}">
            <div class="notification-card-head">
                <div><span class="eyebrow">{{ $notification->type === 'pending_payment' ? 'PAGO' : 'MEMBRESÍA' }}</span><h2>{{ $notification->title }}</h2></div>
                <time>{{ $notification->created_at->timezone('America/Mexico_City')->format('d/m/Y H:i') }}</time>
            </div>
            <p>{{ $notification->body }}</p>
            <div class="notification-card-actions">
                @if(!$notification->read_at)
                    <form method="post" action="{{ route('notifications.read', $notification) }}">@csrf<button class="button button-small">Abrir aviso</button></form>
                @elseif($notification->url)
                    <a class="button button-small" href="{{ $notification->url }}">Ver detalle</a>
                @endif
                @if($notification->read_at)<span class="notification-read-label">Leída</span>@else<span class="notification-new-label">Nueva</span>@endif
            </div>
        </article>
    @empty
        <div class="panel empty">Todavía no hay notificaciones.</div>
    @endforelse
</div>
<div class="pagination">{{ $notifications->links() }}</div>
@endsection
