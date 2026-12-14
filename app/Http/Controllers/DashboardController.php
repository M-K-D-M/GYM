<?php

namespace App\Http\Controllers;

use App\Models\CheckIn;
use App\Models\Gym;
use App\Models\Member;
use App\Models\Plan;
use App\Models\Routine;
use App\Services\GymNotificationService;
use App\Services\FirebaseCloudMessagingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    private function gym(Request $request): Gym
    {
        return $request->user()->gym ?? abort(403, 'Esta cuenta no está asociada a un gimnasio.');
    }

    public function index(Request $request): View
    {
        $gym = $this->gym($request);
        $today = now('America/Mexico_City')->toDateString();
        $lastMembershipDay = now('America/Mexico_City')->addDays(7)->toDateString();
        $newExpiringNotifications = app(GymNotificationService::class)->expiringMemberships($gym);
        if ($newExpiringNotifications->isNotEmpty()) {
            $count = $newExpiringNotifications->count();
            app(FirebaseCloudMessagingService::class)->sendToGym(
                $gym,
                'Membresías próximas a vencer',
                'Tienes '.$count.' membresía(s) que vencen dentro de los próximos 7 días.',
                '/notificaciones',
                'membership-expiring-summary-'.$today,
            );
        }

        return view('dashboard', [
            'gym' => $gym,
            'memberCount' => $gym->members()->count(),
            'activeCount' => $gym->members()->whereDate('expires_at', '>=', $today)->count(),
            'expiringCount' => $gym->members()->whereBetween('expires_at', [$today, $lastMembershipDay])->count(),
            'checkInCount' => $gym->checkIns()->whereDate('checked_in_at', $today)->count(),
            'recentMembers' => $gym->members()->with('plan')->latest()->take(6)->get(),
            'recentCheckIns' => $gym->checkIns()->with('member')->latest('checked_in_at')->take(6)->get(),
            'plans' => $gym->plans()->withCount('members')->orderBy('price')->get(),
            'trainers' => $gym->employees()->where('type', 'trainer')->withCount('assignedMembers')->with(['assignedMembers' => fn ($query) => $query->select('id', 'name', 'trainer_id')->orderBy('name')->limit(5)])->orderBy('name')->get(),
            'todayAppointments' => $gym->appointments()->with(['member', 'services', 'employee'])->where('status', 'scheduled')->whereDate('starts_at', $today)->orderBy('starts_at')->get(),
        ]);
    }

    public function checkInForm(Request $request): View
    {
        return view('check-ins.create', ['members' => $this->gym($request)->members()->orderBy('name')->get()]);
    }

    public function subscription(Request $request): View
    {
        $gym = $this->gym($request);
        $plan = config('subscription_plans.'.$gym->subscription_plan);
        $annual = $gym->billing_period === 'annual';

        return view('subscription', [
            'gym' => $gym,
            'plan' => $plan,
            'monthlyEquivalent' => $annual ? $gym->subscription_amount / 12 : $gym->subscription_amount,
            'annualSavings' => $annual ? ($plan['monthly_price'] * 12) - $gym->subscription_amount : 0,
        ]);
    }

    public function checkIn(Request $request): RedirectResponse
    {
        $gym = $this->gym($request);
        $data = $request->validate(['member_id' => ['required', 'integer', 'exists:members,id']]);
        $member = $gym->members()->findOrFail($data['member_id']);
        if ($member->expires_at && $member->expires_at->lt(today())) {
            return back()->withErrors(['member_id' => 'La membresía de este miembro está vencida; no se puede registrar la entrada.']);
        }
        $gym->checkIns()->create(['member_id' => $member->id, 'checked_in_at' => now()]);
        return redirect()->route('dashboard')->with('status', 'Asistencia registrada.');
    }
}
