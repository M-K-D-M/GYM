<?php

namespace App\Http\Controllers;

use App\Models\Gym;
use App\Models\GymPushToken;
use App\Services\FirebaseCloudMessagingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class PushDeviceController extends Controller
{
    private function gym(Request $request): Gym
    {
        return $request->user()->gym ?? abort(403, 'Esta cuenta no está asociada a un gimnasio.');
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate(['token' => ['required', 'string', 'min:20', 'max:4096']]);
        $hash = hash('sha256', $data['token']);
        GymPushToken::updateOrCreate(
            ['token_hash' => $hash],
            [
                'gym_id' => $this->gym($request)->id,
                'user_id' => $request->user()->id,
                'token' => $data['token'],
            ],
        );

        return response()->json(['message' => 'Este dispositivo ya puede recibir notificaciones push.']);
    }

    public function destroy(Request $request): JsonResponse
    {
        $data = $request->validate(['token' => ['required', 'string', 'min:20', 'max:4096']]);
        $this->gym($request)->pushTokens()->where('token_hash', hash('sha256', $data['token']))->delete();

        return response()->json(['message' => 'Se desactivaron las notificaciones push en este dispositivo.']);
    }

    public function test(Request $request, FirebaseCloudMessagingService $firebase): RedirectResponse
    {
        $gym = $this->gym($request);
        if (!$gym->pushTokens()->exists()) {
            return back()->with('status', 'Activa primero las notificaciones push en este dispositivo.');
        }

        $sent = $firebase->sendToGym($gym, 'Notificación de prueba', 'Firebase está conectado con este dispositivo.', '/panel', 'forja-test-'.now()->timestamp);
        return back()->with('status', $sent > 0
            ? 'Notificación push enviada a '.$sent.' dispositivo(s).'
            : 'No se pudo enviar. Revisa la configuración de Firebase y el archivo de cuenta de servicio.');
    }
}
