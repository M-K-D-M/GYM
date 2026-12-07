@extends('layouts.app')
@section('title','Suscripción')@section('section','Suscripción')
@section('content')
<header class="page-head"><div><div class="eyebrow">PLAN DE {{ mb_strtoupper($gym->name) }}</div><h1>Tu suscripción</h1><p>Consulta el plan seleccionado para tu gimnasio.</p></div><a class="button" href="{{ route('subscription.choose') }}">Cambiar plan</a></header>
<section class="panel subscription-summary"><div class="eyebrow">PLAN {{ mb_strtoupper($plan['name']) }}</div><div class="subscription-overview"><div><h2>{{ $plan['name'] }}</h2><p>Hasta {{ number_format($plan['member_limit']) }} miembros · {{ $plan['branch_label'] }}</p></div><span class="pill pill-yellow">Pago pendiente · demostración</span></div>
<div class="subscription-price"><strong>${{ number_format($gym->subscription_amount, 2) }} MXN</strong><span>{{ $gym->billing_period === 'annual' ? 'por año' : 'por mes' }}</span></div>
@if($gym->billing_period === 'annual')<p class="annual-detail">Equivale a ${{ number_format($monthlyEquivalent, 2) }} MXN al mes. Descuento anual aplicado: 15% (ahorras ${{ number_format($annualSavings, 2) }} MXN al año).</p>@endif
<p class="payment-demo-note">El plan quedó guardado, pero esta versión aún no procesa pagos ni activa cargos automáticos. Cuando se integre una pasarela, desde aquí se completará la contratación.</p>
<a class="button button-primary" href="{{ route('dashboard') }}">Continuar al panel</a></section>
@endsection
