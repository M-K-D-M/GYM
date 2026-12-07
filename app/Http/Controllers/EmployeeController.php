<?php

namespace App\Http\Controllers;

use App\Models\Employee;
use App\Models\Gym;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class EmployeeController extends Controller
{
    private const SPECIALTIES = [
        'Ganancia muscular',
        'Pérdida de peso',
        'Ganancia de fuerza',
        'Acondicionamiento físico',
        'Flexibilidad y movilidad',
        'Preparación deportiva',
    ];

    private function gym(Request $request): Gym { return $request->user()->gym ?? abort(403); }

    public function index(Request $request): View
    {
        $employees = $this->gym($request)->employees()->withCount('assignedMembers')->orderBy('name')->get();
        return view('employees.index', [
            'trainers' => $employees->where('type', 'trainer'),
            'cleaningStaff' => $employees->where('type', 'cleaning'),
        ]);
    }

    public function create(Request $request): View
    {
        $type = $request->query('type', 'trainer');
        abort_unless(in_array($type, ['trainer', 'cleaning'], true), 404);
        return view('employees.form', ['employee' => new Employee(['type' => $type]), 'specialties' => self::SPECIALTIES]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);
        if ($data['type'] === 'cleaning') $data['specialty'] = null;
        $this->gym($request)->employees()->create($data);
        return redirect()->route('employees.index')->with('status', 'Empleado registrado.');
    }

    public function edit(Request $request, int $employee): View
    {
        return view('employees.form', [
            'employee' => $this->gym($request)->employees()->findOrFail($employee),
            'specialties' => self::SPECIALTIES,
        ]);
    }

    public function update(Request $request, int $employee): RedirectResponse
    {
        $record = $this->gym($request)->employees()->findOrFail($employee);
        $data = $this->validated($request);
        if ($data['type'] === 'cleaning') $data['specialty'] = null;
        $record->update($data);
        return redirect()->route('employees.index')->with('status', 'Empleado actualizado.');
    }

    public function destroy(Request $request, int $employee): RedirectResponse
    {
        $this->gym($request)->employees()->findOrFail($employee)->delete();
        return redirect()->route('employees.index')->with('status', 'Empleado eliminado.');
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'type' => ['required', Rule::in(['trainer', 'cleaning'])],
            'name' => ['required', 'string', 'max:160'],
            'phone' => ['nullable', 'string', 'max:40'],
            'specialty' => ['nullable', 'required_if:type,trainer', Rule::in(self::SPECIALTIES)],
            'assignment' => ['nullable', 'string', 'max:160'],
        ]);
    }
}
