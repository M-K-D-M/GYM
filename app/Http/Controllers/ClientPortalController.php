<?php

namespace App\Http\Controllers;

use App\Models\Appointment;
use App\Models\Gym;
use App\Models\Member;
use App\Services\GymNotificationService;
use App\Services\MemberNotificationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class ClientPortalController extends Controller
{
    public function routines(Request $request): View
    {
        $member = $this->member($request);

        return view('client.routines', [
            'member' => $member,
            'gymRoutines' => $member->gym->routines()->whereNull('member_id')->latest()->get(),
            'myRoutines' => $member->routines()->latest()->get(),
        ]);
    }

    public function dashboard(Request $request): View
    {
        $member = $this->member($request);
        $now = now('America/Mexico_City');
        $visits = $member->checkIns()->count();
        $points = $visits * max(1, (int) ($member->gym->points_per_visit ?? 1));
        $rewardThreshold = max(1, (int) ($member->gym->reward_points_threshold ?? 10));

        return view('client.dashboard', [
            'member' => $member->load(['plan', 'trainer']),
            'upcomingAppointments' => $member->appointments()->with(['services', 'employee'])
                ->where('status', 'scheduled')->where('starts_at', '>=', $now)->orderBy('starts_at')->take(8)->get(),
            'checkIns' => $member->checkIns()->latest('checked_in_at')->paginate(10),
            'notifications' => $member->portalNotifications()->latest()->take(8)->get(),
            'services' => $member->gym->services ?? [],
            'visitCount' => $visits,
            'points' => $points,
            'rewardThreshold' => $rewardThreshold,
            'rewardsEarned' => intdiv($points, $rewardThreshold),
            'pointsToNextReward' => $rewardThreshold - ($points % $rewardThreshold),
            'rewardDescription' => $member->gym->reward_description ?? 'Beneficio especial del gimnasio',
        ]);
    }

    public function create(Request $request): View
    {
        $member = $this->member($request)->load('trainer');
        return view('client.booking', [
            'member' => $member,
            'services' => $member->gym->services ?? [],
            'trainers' => $member->gym->employees()->where('type', 'trainer')->orderBy('name')->get(),
            'preferredTrainerId' => $member->trainer_id,
        ]);
    }

    public function availableTrainers(Request $request): JsonResponse
    {
        $member = $this->member($request);
        $data = $request->validate([
            'appointment_date' => ['required', 'date_format:Y-m-d', 'after_or_equal:today'],
            'start_time' => ['required', 'date_format:H:i'],
            'service_id' => ['required', 'integer', 'min:0'],
        ]);

        $service = ($member->gym->services ?? [])[$data['service_id']] ?? null;
        abort_unless(is_array($service), 422, 'El servicio seleccionado no existe.');
        $startsAt = Carbon::createFromFormat('Y-m-d H:i', $data['appointment_date'].' '.$data['start_time'], 'America/Mexico_City');
        $endsAt = $startsAt->copy()->addMinutes((int) ($service['duration_minutes'] ?? 0));
        $hours = $this->openingHours($member->gym, $startsAt);
        if ($startsAt->lt(now('America/Mexico_City')) || $hours['closed'] || ! $hours['opens_at'] || ! $hours['closes_at'] || $startsAt->format('H:i') < $hours['opens_at'] || $endsAt->format('H:i') > $hours['closes_at']) {
            return response()->json(['trainers' => [], 'message' => 'El horario elegido está fuera del horario de atención.']);
        }
        $available = $member->gym->employees()->where('type', 'trainer')->orderBy('name')->get()
            ->reject(fn ($trainer) => $trainer->appointments()->where('status', 'scheduled')
                ->where('starts_at', '<', $endsAt)->where('ends_at', '>', $startsAt)->exists())
            ->map(fn ($trainer) => ['id' => $trainer->id, 'name' => $trainer->name, 'specialty' => $trainer->specialty])
            ->values();

        return response()->json(['trainers' => $available]);
    }

    public function store(Request $request, MemberNotificationService $memberNotifications, GymNotificationService $gymNotifications): RedirectResponse
    {
        $member = $this->member($request);
        $gym = $member->gym;
        $serviceKeys = array_map('strval', array_keys($gym->services ?? []));
        $data = $request->validate([
            'service_id' => ['required', 'integer', Rule::in($serviceKeys)],
            'appointment_date' => ['required', 'date_format:Y-m-d', 'after_or_equal:today'],
            'start_time' => ['required', 'date_format:H:i'],
            'employee_id' => ['nullable', 'integer', Rule::exists('employees', 'id')->where(fn ($query) => $query->where('gym_id', $gym->id)->where('type', 'trainer'))],
        ]);

        $service = ($gym->services ?? [])[(int) $data['service_id']];
        $startsAt = Carbon::createFromFormat('Y-m-d H:i', $data['appointment_date'].' '.$data['start_time'], 'America/Mexico_City');
        if ($startsAt->lt(now('America/Mexico_City'))) {
            throw ValidationException::withMessages(['start_time' => 'Elige una hora futura.']);
        }

        $duration = (int) ($service['duration_minutes'] ?? 0);
        if ($duration < 1) throw ValidationException::withMessages(['service_id' => 'Este servicio no tiene una duración válida.']);
        $endsAt = $startsAt->copy()->addMinutes($duration);
        $hours = $this->openingHours($gym, $startsAt);
        if ($hours['closed'] || ! $hours['opens_at'] || ! $hours['closes_at'] || $startsAt->format('H:i') < $hours['opens_at'] || $endsAt->format('H:i') > $hours['closes_at']) {
            throw ValidationException::withMessages(['start_time' => 'La cita debe quedar dentro del horario de atención del gimnasio.']);
        }

        if (empty($data['employee_id']) && $gym->employees()->where('type', 'trainer')->exists()) {
            throw ValidationException::withMessages(['employee_id' => 'Selecciona un entrenador disponible.']);
        }

        $appointment = DB::transaction(function () use ($gym, $member, $data, $service, $startsAt, $endsAt, $duration) {
            Member::whereKey($member->id)->lockForUpdate()->firstOrFail();
            if ($member->appointments()->where('status', 'scheduled')->where('starts_at', '<', $endsAt)->where('ends_at', '>', $startsAt)->exists()) {
                throw ValidationException::withMessages(['start_time' => 'Ya tienes otra cita en ese horario.']);
            }
            if (! empty($data['employee_id'])) {
                $trainer = $gym->employees()->where('type', 'trainer')->lockForUpdate()->findOrFail($data['employee_id']);
                if ($trainer->appointments()->where('status', 'scheduled')->where('starts_at', '<', $endsAt)->where('ends_at', '>', $startsAt)->exists()) {
                    throw ValidationException::withMessages(['employee_id' => 'El entrenador ya tiene una cita en ese horario. Actualiza la disponibilidad e inténtalo de nuevo.']);
                }
            }
            $appointment = $gym->appointments()->create([
                'member_id' => $member->id,
                'employee_id' => $data['employee_id'] ?? null,
                'starts_at' => $startsAt,
                'ends_at' => $endsAt,
                'total_cost' => (float) ($service['price'] ?? 0),
                'status' => 'scheduled',
                'payment_status' => 'pending',
            ]);
            $appointment->services()->create([
                'name' => $service['name'],
                'duration_minutes' => $duration,
                'price' => (float) $service['price'],
            ]);
            return $appointment;
        });

        $memberNotifications->send($member, 'appointment_confirmed', 'Cita solicitada', 'Tu cita de '.$service['name'].' quedó agendada para el '.$startsAt->format('d/m/Y').' a las '.$startsAt->format('H:i').'.', '/cliente', 'appointment-confirmed:'.$appointment->id, $appointment);
        $gymNotifications->pendingAppointmentPayment($appointment);

        return redirect()->route('client.dashboard')->with('status', 'Tu cita quedó agendada. Revisa el panel para ver sus detalles.');
    }

    public function cancel(Request $request, int $appointment, MemberNotificationService $notifications): RedirectResponse
    {
        $member = $this->member($request);
        $record = $member->appointments()->where('status', 'scheduled')->findOrFail($appointment);
        abort_if($record->starts_at->lte(now()), 422, 'Ya no puedes cancelar una cita que comenzó. Contacta al gimnasio.');
        $record->update(['status' => 'cancelled']);
        $notifications->send($member, 'appointment_cancelled', 'Cita cancelada', 'Tu cita del '.$record->starts_at->format('d/m/Y').' a las '.$record->starts_at->format('H:i').' fue cancelada.', '/cliente', 'appointment-cancelled:'.$record->id, $record);
        return redirect()->route('client.dashboard')->with('status', 'La cita fue cancelada.');
    }

    private function member(Request $request): Member
    {
        $user = $request->user();
        abort_unless($user->member && $user->member->gym_id === $user->gym_id, 403);
        return $user->member->load('gym');
    }

    private function openingHours(Gym $gym, Carbon $date): array
    {
        $key = strtolower($date->englishDayOfWeek);
        return ($gym->opening_hours ?? [])[$key] ?? ['closed' => $key === 'sunday', 'opens_at' => '06:00', 'closes_at' => '22:00'];
    }
}
