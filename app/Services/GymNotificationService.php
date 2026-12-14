<?php

namespace App\Services;

use App\Models\Appointment;
use App\Models\Gym;
use App\Models\GymNotification;
use App\Services\FirebaseCloudMessagingService;
use Illuminate\Support\Collection;

class GymNotificationService
{
    public function pendingAppointmentPayment(Appointment $appointment): GymNotification
    {
        $appointment->loadMissing(['member', 'gym']);
        $startsAt = $appointment->starts_at->timezone('America/Mexico_City');

        $notification = $appointment->gym->notifications()->firstOrCreate(
            ['dedupe_key' => 'appointment-pending-payment:'.$appointment->id],
            [
                'type' => 'pending_payment',
                'title' => 'Nueva cita agendada',
                'body' => $appointment->member->name.' agendó una cita por $'.number_format((float) $appointment->total_cost, 2).' para el '.$startsAt->format('d/m/Y').' a las '.$startsAt->format('H:i').'. El pago está pendiente.',
                'url' => '/citas',
            ],
        );

        if ($notification->wasRecentlyCreated) {
            app(FirebaseCloudMessagingService::class)->sendToGym(
                $appointment->gym,
                $notification->title,
                $notification->body,
                $notification->url ?: '/citas',
                'forja-'.$notification->type.'-'.$notification->id,
            );
        }

        return $notification;
    }

    public function expiringMemberships(Gym $gym): Collection
    {
        $today = now('America/Mexico_City')->toDateString();
        $lastDay = now('America/Mexico_City')->addDays(7)->toDateString();
        $members = $gym->members()
            ->whereBetween('expires_at', [$today, $lastDay])
            ->orderBy('expires_at')
            ->get(['id', 'name', 'expires_at']);

        return $members->map(function ($member) use ($gym) {
            $expiresAt = $member->expires_at->format('d/m/Y');
            $notification = $gym->notifications()->firstOrCreate(
                ['dedupe_key' => 'membership-expiring:'.$member->id.':'.$member->expires_at->toDateString()],
                [
                    'type' => 'membership_expiring',
                    'title' => 'Membresía próxima a vencer',
                    'body' => 'La membresía de '.$member->name.' vence el '.$expiresAt.'.',
                    'url' => '/miembros/'.$member->id.'/edit',
                ],
            );

            return $notification->wasRecentlyCreated ? $notification : null;
        })->filter()->values();
    }
}
