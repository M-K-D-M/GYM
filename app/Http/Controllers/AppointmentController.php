<?php

namespace App\Http\Controllers;

use App\Models\Appointment;
use App\Models\Gym;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use App\Services\GymNotificationService;

class AppointmentController extends Controller
{
    private function gym(Request $request): Gym { return $request->user()->gym ?? abort(403); }

    public function index(Request $request): View
    {
        $gym = $this->gym($request);
        return view('appointments.index', [
            'appointments' => $gym->appointments()->with(['member', 'services', 'employee'])->orderBy('starts_at')->paginate(20),
        ]);
    }

    public function create(Request $request): View
    {
        $gym = $this->gym($request);
        return view('appointments.form', [
            'members' => $gym->members()->orderBy('name')->get(),
            'services' => $gym->services ?? [],
            'trainers' => $gym->employees()->where('type', 'trainer')->orderBy('name')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $gym = $this->gym($request);
        $services = $gym->services ?? [];
        $serviceKeys = array_map('strval', array_keys($services));
        $data = $request->validate([
            'member_id' => ['required', 'integer', Rule::exists('members', 'id')->where('gym_id', $gym->id)],
            'appointment_date' => ['required', 'date_format:Y-m-d', 'after_or_equal:today'],
            'start_time' => ['required', 'date_format:H:i'],
            'service_ids' => ['required', 'array', 'min:1', 'max:20'],
            'service_ids.*' => ['required', 'integer', Rule::in($serviceKeys)],
            'employee_id' => ['nullable', 'integer', Rule::exists('employees', 'id')->where(fn ($query) => $query->where('gym_id', $gym->id)->where('type', 'trainer'))],
        ], [
            'service_ids.required' => 'Selecciona al menos un servicio para la cita.',
            'service_ids.min' => 'Selecciona al menos un servicio para la cita.',
        ]);

        $selectedServices = collect($data['service_ids'])->map(fn ($key) => $services[(int) $key]);
        $duration = (int) $selectedServices->sum(fn (array $service) => (int) ($service['duration_minutes'] ?? 0));
        $total = round((float) $selectedServices->sum(fn (array $service) => (float) ($service['price'] ?? 0)), 2);
        if ($duration < 1) {
            throw ValidationException::withMessages(['service_ids' => 'Los servicios seleccionados no tienen una duración válida.']);
        }

        $startsAt = Carbon::createFromFormat('Y-m-d H:i', $data['appointment_date'].' '.$data['start_time']);
        if ($startsAt->lt(now())) {
            throw ValidationException::withMessages(['start_time' => 'La hora de inicio debe ser futura.']);
        }
        $endsAt = $startsAt->copy()->addMinutes($duration);

        $appointment = DB::transaction(function () use ($gym, $data, $selectedServices, $startsAt, $endsAt, $total) {
            \App\Models\Member::whereKey($data['member_id'])->lockForUpdate()->firstOrFail();
            $hasMemberConflict = $gym->appointments()->where('member_id', $data['member_id'])->where('status', 'scheduled')
                ->where('starts_at', '<', $endsAt)->where('ends_at', '>', $startsAt)->exists();
            if ($hasMemberConflict) throw ValidationException::withMessages(['start_time' => 'Este miembro ya tiene una cita en ese horario.']);
            if (! empty($data['employee_id'])) {
                $trainer = $gym->employees()->where('type', 'trainer')->lockForUpdate()->findOrFail($data['employee_id']);
                if ($trainer->appointments()->where('status', 'scheduled')->where('starts_at', '<', $endsAt)->where('ends_at', '>', $startsAt)->exists()) {
                    throw ValidationException::withMessages(['employee_id' => 'El entrenador ya tiene una cita en ese horario.']);
                }
            }
            $appointment = $gym->appointments()->create([
                'member_id' => $data['member_id'],
                'employee_id' => $data['employee_id'] ?? null,
                'starts_at' => $startsAt,
                'ends_at' => $endsAt,
                'total_cost' => $total,
                'payment_status' => 'pending',
            ]);

            foreach ($selectedServices as $service) {
                $appointment->services()->create([
                    'name' => $service['name'],
                    'duration_minutes' => $service['duration_minutes'],
                    'price' => $service['price'],
                ]);
            }

            return $appointment;
        });

        $notification = app(GymNotificationService::class)->pendingAppointmentPayment($appointment);

        return redirect()->route('appointments.index')
            ->with('status', 'Cita registrada correctamente.');
    }

    public function destroy(Request $request, int $appointment, \App\Services\MemberNotificationService $notifications): RedirectResponse
    {
        $record = $this->gym($request)->appointments()->with('member.user')->findOrFail($appointment);
        if ($record->member->user) {
            $notifications->send($record->member, 'appointment_cancelled', 'Cita cancelada', 'El gimnasio canceló tu cita del '.$record->starts_at->format('d/m/Y').' a las '.$record->starts_at->format('H:i').'.', '/cliente', 'appointment-owner-cancelled:'.$record->id, $record);
        }
        $record->delete();

        return redirect()->route('appointments.index')->with('status', 'La cita y sus servicios fueron cancelados.');
    }

    public function markAttended(Request $request, int $appointment): RedirectResponse
    {
        $record = $this->gym($request)->appointments()->findOrFail($appointment);
        abort_unless($record->status === 'scheduled', 422, 'Solo puedes cerrar una cita agendada.');
        $record->update(['status' => 'attended']);
        return redirect()->route('appointments.index')->with('status', 'La cita quedó marcada como atendida.');
    }
}
