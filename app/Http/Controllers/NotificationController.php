<?php

namespace App\Http\Controllers;

use App\Models\Gym;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class NotificationController extends Controller
{
    private function gym(Request $request): Gym
    {
        return $request->user()->gym ?? abort(403, 'Esta cuenta no está asociada a un gimnasio.');
    }

    public function index(Request $request): View
    {
        $gym = $this->gym($request);

        return view('notifications.index', [
            'notifications' => $gym->notifications()->latest()->paginate(25),
            'unreadCount' => $gym->notifications()->whereNull('read_at')->count(),
        ]);
    }

    public function markRead(Request $request, int $notification): RedirectResponse
    {
        $record = $this->gym($request)->notifications()->findOrFail($notification);
        $record->update(['read_at' => now()]);

        return redirect()->to($record->url ?: route('notifications.index'));
    }

    public function markAllRead(Request $request): RedirectResponse
    {
        $this->gym($request)->notifications()->whereNull('read_at')->update(['read_at' => now()]);

        return redirect()->route('notifications.index')->with('status', 'Notificaciones marcadas como leídas.');
    }
}
