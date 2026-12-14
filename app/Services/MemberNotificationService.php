<?php

namespace App\Services;

use App\Models\Appointment;
use App\Models\Member;
use App\Models\MemberNotification;
use App\Models\User;
use Illuminate\Support\Str;

class MemberNotificationService
{
    public function send(Member $member, string $type, string $title, string $body, string $url, string $dedupeKey, ?Appointment $appointment = null): MemberNotification
    {
        $notification = $member->portalNotifications()->firstOrCreate(
            ['dedupe_key' => $dedupeKey],
            ['type' => $type, 'title' => $title, 'body' => $body, 'url' => $url, 'appointment_id' => $appointment?->id],
        );

        if (! $notification->push_sent_at && $member->user) {
            $sent = app(FirebaseCloudMessagingService::class)->sendToUser(
                $member->user, $notification->title, $notification->body, $notification->url,
                'forja-member-'.$notification->id,
            );
            if ($sent > 0) $notification->update(['push_sent_at' => now()]);
        }

        return $notification;
    }

    public function promote(User $owner, string $title, string $body): int
    {
        $members = $owner->gym->members()->with('user')->get();
        $sentTo = 0;
        foreach ($members as $member) {
            if (! $member->user) continue;
            $this->send($member, 'promotion', $title, $body, '/cliente', 'promotion:'.Str::uuid());
            $sentTo++;
        }
        return $sentTo;
    }
}
