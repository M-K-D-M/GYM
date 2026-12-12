<?php

namespace App\Http\Controllers;

use App\Models\Gym;
use App\Models\GymPushToken;
use Illuminate\Http\JsonResponse;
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
}
