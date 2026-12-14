<?php

namespace App\Http\Controllers;

use App\Models\Gym;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class SubscriptionController extends Controller
{
    private function gym(Request $request): Gym
    {
        return $request->user()->gym ?? abort(403, 'Esta cuenta no está asociada a un gimnasio.');
    }

    public function choose(Request $request): View
    {
        return view('subscription.choose', [
            'gym' => $this->gym($request),
            'plans' => config('subscription_plans'),
            'annualDiscount' => 15,
        ]);
    }

    public function select(Request $request): RedirectResponse
    {
        $plans = config('subscription_plans');
        $data = $request->validate([
            'plan' => ['required', 'string', Rule::in(array_keys($plans))],
            'billing_period' => ['required', Rule::in(['monthly', 'annual'])],
        ]);

        $plan = $plans[$data['plan']];
        $amount = $data['billing_period'] === 'annual'
            ? round($plan['monthly_price'] * 12 * 0.85, 2)
            : $plan['monthly_price'];

        $this->gym($request)->update([
            'subscription_plan' => $data['plan'],
            'billing_period' => $data['billing_period'],
            'subscription_amount' => $amount,
            'subscription_status' => 'pending',
        ]);

        return redirect()->route('business.profile.edit')->with('status', 'Plan guardado. Elige el método de pago con el gimnasio; este prototipo no procesa cargos.');
    }
}
