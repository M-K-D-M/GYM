<?php

namespace App\Http\Controllers;

use App\Models\Gym;
use App\Models\Member;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;

class MemberController extends Controller
{
    private function gym(Request $request): Gym { return $request->user()->gym ?? abort(403); }

    public function index(Request $request): View
    {
        $gym = $this->gym($request);
        return view('members.index', ['members' => $gym->members()->with(['plan', 'trainer'])->latest()->paginate(15), 'plans' => $gym->plans()->orderBy('name')->get()]);
    }

    public function create(Request $request): View { $gym = $this->gym($request); return view('members.form', ['member' => new Member(['started_at' => today()]), 'plans' => $gym->plans()->orderBy('name')->get(), 'trainers' => $gym->employees()->where('type', 'trainer')->orderBy('name')->get()]); }
    public function edit(Request $request, int $member): View { $gym = $this->gym($request); return view('members.form', ['member' => $gym->members()->findOrFail($member), 'plans' => $gym->plans()->orderBy('name')->get(), 'trainers' => $gym->employees()->where('type', 'trainer')->orderBy('name')->get()]); }

    public function store(Request $request): RedirectResponse
    {
        $gym = $this->gym($request);
        $memberLimit = config('subscription_plans.'.$gym->subscription_plan.'.member_limit', 5000);
        if ($gym->members()->count() >= $memberLimit) {
            return back()->withInput()->withErrors(['name' => 'Tu plan llegó al límite de '.$memberLimit.' miembros. Cambia de plan para ampliar la capacidad.']);
        }
        $data = $this->validated($request, $gym);
        $startedAt = today();
        $plan = ! empty($data['plan_id']) ? $gym->plans()->findOrFail($data['plan_id']) : null;
        $data['trainer_id'] = $plan && $this->isVip($plan->name) ? ($data['trainer_id'] ?? null) : null;
        $data['started_at'] = $startedAt->toDateString();
        $data['expires_at'] = $plan ? $startedAt->copy()->addDays($plan->duration_days)->toDateString() : null;
        $gym->members()->create($data);
        return redirect()->route('members.index')->with('status', 'Miembro registrado.');
    }

    public function update(Request $request, int $member): RedirectResponse
    {
        $gym = $this->gym($request);
        $record = $gym->members()->findOrFail($member);
        $data = $this->validated($request, $gym);
        $plan = ! empty($data['plan_id']) ? $gym->plans()->findOrFail($data['plan_id']) : null;
        $data['trainer_id'] = $plan && $this->isVip($plan->name) ? ($data['trainer_id'] ?? null) : null;
        if ((string) ($data['plan_id'] ?? '') !== (string) ($record->plan_id ?? '')) {
            $startedAt = $record->started_at ?? $record->created_at?->toDateString() ?? today()->toDateString();
            $plan = ! empty($data['plan_id']) ? $gym->plans()->findOrFail($data['plan_id']) : null;
            $data['expires_at'] = $plan ? Carbon::parse($startedAt)->addDays($plan->duration_days)->toDateString() : null;
        }
        $record->update($data);
        return redirect()->route('members.index')->with('status', 'Cambios guardados.');
    }

    public function destroy(Request $request, int $member): RedirectResponse
    {
        $this->gym($request)->members()->findOrFail($member)->delete();
        return redirect()->route('members.index')->with('status', 'Miembro eliminado.');
    }

    private function validated(Request $request, Gym $gym): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:160'],
            'phone' => ['nullable', 'string', 'max:40'],
            'plan_id' => ['nullable', 'integer', Rule::exists('plans', 'id')->where('gym_id', $gym->id)],
            'trainer_id' => ['nullable', 'integer', Rule::exists('employees', 'id')->where(fn ($query) => $query->where('gym_id', $gym->id)->where('type', 'trainer'))],
            'injuries' => ['nullable', 'string', 'max:5000'],
        ]);

        $plan = ! empty($data['plan_id']) ? $gym->plans()->findOrFail($data['plan_id']) : null;
        if (! empty($data['trainer_id']) && (! $plan || ! $this->isVip($plan->name))) {
            throw ValidationException::withMessages(['trainer_id' => 'Solo las membresías VIP pueden tener un entrenador asignado.']);
        }
        return $data;
    }

    private function isVip(string $planName): bool
    {
        return str_contains(mb_strtolower($planName), 'vip');
    }
}
