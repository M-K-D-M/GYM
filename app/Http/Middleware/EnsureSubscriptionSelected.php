<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureSubscriptionSelected
{
    public function handle(Request $request, Closure $next): Response
    {
        $gym = $request->user()?->gym;
        if (! $gym?->subscription_plan || $gym->subscription_status === 'pending_selection') {
            return redirect()->route('subscription.choose');
        }

        return $next($request);
    }
}
