@extends('layouts.app')
@section('title', 'Planes')
@section('content')
<header class="page-head pricing-heading"><div><div class="eyebrow">PLANES PARA {{ mb_strtoupper($gym->name) }}</div><h1>Elige cómo quieres crecer</h1><p>Compara capacidad y herramientas. El plan se cobra por gimnasio.</p></div><div class="annual-callout"><strong>Pago anual</strong><span>12 meses con <b>15% de descuento</b></span></div></header>
<div class="flash">Elegir un plan es necesario para continuar. Este prototipo guarda la selección, pero no procesa ni verifica pagos.</div>
<div class="pricing-grid">
    @foreach($plans as $key => $plan)
        @php
            $annualTotal = round($plan['monthly_price'] * 12 * 0.85, 2);
            $annualMonthly = $annualTotal / 12;
            $annualSavings = ($plan['monthly_price'] * 12) - $annualTotal;
            $selected = $gym->subscription_plan === $key && $gym->subscription_status !== 'pending_selection';
        @endphp
        <article class="pricing-card {{ $plan['featured'] ? 'pricing-featured' : '' }}">
            @if($plan['featured'])<div class="popular-label">MÁS ELEGIDO</div>@endif
            <div class="pricing-top"><div><div class="eyebrow">{{ $plan['branch_label'] }}</div><h2>{{ $plan['name'] }}</h2></div>@if($selected)<span class="pill pill-green">Actual</span>@endif</div>
            <p class="pricing-description">{{ $plan['tagline'] }}</p>
            <div class="monthly-price">${{ number_format($plan['monthly_price'], 0) }} <small>MXN / mes</small></div>
            <div class="annual-price"><span>Pago anual</span><strong>${{ number_format($annualTotal, 2) }} <small>MXN / año</small></strong><small>Equivale a ${{ number_format($annualMonthly, 2) }}/mes · ahorras ${{ number_format($annualSavings, 2) }}</small></div>
            <ul class="feature-list">
                @foreach($plan['features'] as $feature)
                    <li><span class="feature-check {{ $feature['available'] ? '' : 'feature-upcoming' }}">{{ $feature['available'] ? '✓' : '＋' }}</span><span>{{ $feature['text'] }} @unless($feature['available'])<small>Próximamente</small>@endunless</span></li>
                @endforeach
            </ul>
            <div class="plan-actions">
                <form method="post" action="{{ route('subscription.select') }}">@csrf<input type="hidden" name="plan" value="{{ $key }}"><input type="hidden" name="billing_period" value="monthly"><button class="button {{ $plan['featured'] ? 'button-primary' : '' }}">Elegir mensual</button></form>
                <form method="post" action="{{ route('subscription.select') }}">@csrf<input type="hidden" name="plan" value="{{ $key }}"><input type="hidden" name="billing_period" value="annual"><button class="button button-annual">Elegir anual · ahorra 15%</button></form>
            </div>
        </article>
    @endforeach
</div>
<p class="pricing-note">Precios de referencia en MXN por gimnasio. La selección se guarda en esta versión; todavía no se realiza ningún cargo. Las funciones marcadas «Próximamente» requieren desarrollo e integraciones adicionales.</p>
@endsection
