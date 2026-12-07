<?php

namespace App\Http\Controllers;

use App\Models\Gym;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class RoutineController extends Controller
{
    private function gym(Request $request): Gym { return $request->user()->gym ?? abort(403); }
    public function index(Request $request): View { $gym = $this->gym($request); return view('routines.index', ['routines' => $gym->routines()->with('member')->latest()->paginate(15)]); }
    public function create(Request $request): View
    {
        $gym = $this->gym($request);

        return view('routines.form', [
            'routine' => null,
            'members' => $gym->members()->with('plan')->orderBy('name')->get(),
            'trainers' => $gym->employees()->where('type', 'trainer')->orderBy('name')->get(),
        ]);
    }

    public function edit(Request $request, int $routine): View
    {
        $gym = $this->gym($request);

        return view('routines.form', [
            'routine' => $gym->routines()->findOrFail($routine),
            'members' => $gym->members()->with('plan')->orderBy('name')->get(),
            'trainers' => $gym->employees()->where('type', 'trainer')->orderBy('name')->get(),
        ]);
    }
    public function store(Request $request): RedirectResponse { $gym = $this->gym($request); $gym->routines()->create($this->validated($request, $gym)); return redirect()->route('routines.index')->with('status', 'Rutina creada.'); }
    public function update(Request $request, int $routine): RedirectResponse { $gym = $this->gym($request); $gym->routines()->findOrFail($routine)->update($this->validated($request, $gym)); return redirect()->route('routines.index')->with('status', 'Rutina actualizada.'); }
    public function destroy(Request $request, int $routine): RedirectResponse { $this->gym($request)->routines()->findOrFail($routine)->delete(); return redirect()->route('routines.index')->with('status', 'Rutina eliminada.'); }
    private function validated(Request $request, Gym $gym): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:160'],
            'description' => ['required', 'string', 'max:8000'],
            'member_id' => ['nullable', 'integer', Rule::exists('members', 'id')->where('gym_id', $gym->id)],
            'trainer_id' => ['nullable', 'integer', Rule::exists('employees', 'id')->where(fn ($query) => $query->where('gym_id', $gym->id)->where('type', 'trainer'))],
        ]);

        $member = ! empty($data['member_id'])
            ? $gym->members()->with('plan')->findOrFail($data['member_id'])
            : null;
        $isVip = $member && str_contains(mb_strtolower($member->plan?->name ?? ''), 'vip');

        $data['coach'] = $isVip && ! empty($data['trainer_id'])
            ? $gym->employees()->where('type', 'trainer')->findOrFail($data['trainer_id'])->name
            : null;
        unset($data['trainer_id']);

        return $data;
    }
}
