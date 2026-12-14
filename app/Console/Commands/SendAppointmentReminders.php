<?php

namespace App\Console\Commands;

use App\Models\Appointment;
use App\Services\MemberNotificationService;
use Illuminate\Console\Command;

class SendAppointmentReminders extends Command
{
    protected $signature = 'forja:send-appointment-reminders';
    protected $description = 'Envía recordatorios a miembros sobre citas próximas.';

    public function handle(MemberNotificationService $notifications): int
    {
        $from = now()->addHours(23);
        $until = now()->addHours(24);
        Appointment::with(['member.user', 'services'])
            ->where('status', 'scheduled')
            ->whereBetween('starts_at', [$from, $until])
            ->whereHas('member.user', fn ($query) => $query->where('role', 'client'))
            ->orderBy('starts_at')
            ->get()
            ->each(function (Appointment $appointment) use ($notifications) {
                $serviceNames = $appointment->services->pluck('name')->join(', ');
                $start = $appointment->starts_at;
                $notifications->send(
                    $appointment->member,
                    'appointment_reminder',
                    'Recordatorio de cita',
                    'Te esperamos mañana, '.$start->format('d/m').' a las '.$start->format('H:i').($serviceNames ? ' para '.$serviceNames : '').'.',
                    '/cliente',
                    'appointment-reminder:'.$appointment->id,
                    $appointment,
                );
            });

        return self::SUCCESS;
    }
}
