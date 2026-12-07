<section class="panel business-summary">
    <div class="panel-head"><h2>Tu negocio</h2><a href="{{ route('business.profile.edit') }}">Personalizar →</a></div>
    @forelse($gym->services ?? [] as $service)
        <div class="plan-line"><span>{{ $service['name'] }}<small>{{ $service['duration_minutes'] }} min</small></span><strong>${{ number_format($service['price'], 2) }}</strong></div>
    @empty
        <div class="empty">Agrega tus servicios y precios.</div>
    @endforelse
    @if($gym->opening_hours)
        <div class="business-hours-note">Horario configurado para {{ collect($gym->opening_hours)->filter(fn ($hours) => ! ($hours['closed'] ?? true))->count() }} días de la semana.</div>
    @endif
</section>
