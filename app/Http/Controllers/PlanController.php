<?php

namespace App\Http\Controllers;

use App\Models\Gym;
use App\Models\Plan;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PlanController extends Controller
{
    private function gym(Request $request): Gym { return $request->user()->gym ?? abort(403); }
    public function index(Request $request): View { return view('plans.index', ['plans' => $this->gym($request)->plans()->withCount('members')->orderBy('price')->get()]); }
    public function create(): View { return view('plans.form', ['plan' => new Plan()]); }
    public function edit(Request $request, int $plan): View { return view('plans.form', ['plan' => $this->gym($request)->plans()->findOrFail($plan)]); }
    public function store(Request $request): RedirectResponse { $this->gym($request)->plans()->create($this->validated($request)); return redirect()->route('plans.index')->with('status', 'Plan creado.'); }
    public function update(Request $request, int $plan): RedirectResponse { $this->gym($request)->plans()->findOrFail($plan)->update($this->validated($request)); return redirect()->route('plans.index')->with('status', 'Plan actualizado.'); }
    public function destroy(Request $request, int $plan): RedirectResponse { $this->gym($request)->plans()->findOrFail($plan)->delete(); return redirect()->route('plans.index')->with('status', 'Plan eliminado.'); }
    private function validated(Request $request): array { return $request->validate(['name' => ['required', 'string', 'max:120'], 'price' => ['required', 'numeric', 'min:0', 'max:99999999'], 'duration_days' => ['required', 'integer', 'min:1', 'max:3650'], 'description' => ['nullable', 'string', 'max:1000']]); }
}
