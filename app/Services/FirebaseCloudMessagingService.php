<?php

namespace App\Services;

use App\Models\Gym;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

class FirebaseCloudMessagingService
{
    public function sendToGym(Gym $gym, string $title, string $body, string $url, string $tag): int
    {
        $ownerDevices = $gym->pushTokens()->whereHas('user', fn ($query) => $query->where('role', 'owner'))->get();
        return $this->sendToDevices($ownerDevices, $title, $body, $url, $tag);
    }

    public function sendToUser(\App\Models\User $user, string $title, string $body, string $url, string $tag): int
    {
        return $this->sendToDevices($user->gymPushTokens()->get(), $title, $body, $url, $tag);
    }

    private function sendToDevices($devices, string $title, string $body, string $url, string $tag): int
    {
        $credentials = $this->credentials();
        if (!$credentials || $devices->isEmpty()) return 0;

        $projectId = config('firebase.project_id') ?: ($credentials['project_id'] ?? null);
        if (!$projectId) return 0;

        $sent = 0;
        foreach ($devices as $device) {
            try {
                $response = Http::acceptJson()->withToken($this->accessToken($credentials))
                    ->timeout(12)
                    ->post('https://fcm.googleapis.com/v1/projects/'.rawurlencode($projectId).'/messages:send', [
                        'message' => [
                            'token' => $device->token,
                            'notification' => [
                                'title' => $title,
                                'body' => $body,
                            ],
                            'data' => [
                                'title' => $title,
                                'body' => $body,
                                'url' => url($url),
                                'tag' => $tag,
                                'icon' => url('/icons/forja-192.png'),
                            ],
                            'webpush' => [
                                'headers' => ['Urgency' => 'high'],
                                'notification' => [
                                    'title' => $title,
                                    'body' => $body,
                                    'icon' => url('/icons/forja-192.png'),
                                    'badge' => url('/icons/forja-192.png'),
                                    'tag' => $tag,
                                    'requireInteraction' => true,
                                    'data' => ['url' => url($url)],
                                ],
                                'fcm_options' => ['link' => url($url)],
                            ],
                        ],
                    ]);

                if ($response->successful()) {
                    $sent++;
                    continue;
                }

                $responseBody = $response->json();
                if ($response->status() === 404 || str_contains(json_encode($responseBody), 'UNREGISTERED')) {
                    $device->delete();
                }
                Log::warning('Firebase no pudo enviar una notificación push.', [
                    'status' => $response->status(),
                    'response' => $responseBody,
                    'token_hash' => $device->token_hash,
                ]);
            } catch (Throwable $exception) {
                Log::warning('Error al intentar enviar una notificación con Firebase.', [
                    'message' => $exception->getMessage(),
                    'token_hash' => $device->token_hash,
                ]);
            }
        }

        return $sent;
    }

    private function credentials(): ?array
    {
        $path = config('firebase.credentials');
        if (!$path || !is_file($path)) return null;

        $data = json_decode((string) file_get_contents($path), true);
        return is_array($data) && !empty($data['client_email']) && !empty($data['private_key']) ? $data : null;
    }

    private function accessToken(array $credentials): string
    {
        $cacheKey = 'firebase-fcm-access-token-'.sha1($credentials['client_email']);

        return Cache::remember($cacheKey, now()->addMinutes(50), function () use ($credentials) {
            $issuedAt = time();
            $claims = [
                'iss' => $credentials['client_email'],
                'scope' => 'https://www.googleapis.com/auth/firebase.messaging',
                'aud' => 'https://oauth2.googleapis.com/token',
                'iat' => $issuedAt,
                'exp' => $issuedAt + 3600,
            ];
            $unsigned = $this->base64Url(json_encode(['alg' => 'RS256', 'typ' => 'JWT']))
                .'.'.$this->base64Url(json_encode($claims));
            $privateKey = openssl_pkey_get_private($credentials['private_key']);
            if (!$privateKey || !openssl_sign($unsigned, $signature, $privateKey, OPENSSL_ALGO_SHA256)) {
                throw new \RuntimeException('No fue posible firmar la solicitud de Firebase.');
            }

            $assertion = $unsigned.'.'.$this->base64Url($signature);
            $response = Http::asForm()->timeout(12)->post('https://oauth2.googleapis.com/token', [
                'grant_type' => 'urn:ietf:params:oauth:grant-type:jwt-bearer',
                'assertion' => $assertion,
            ])->throw()->json();

            if (empty($response['access_token'])) throw new \RuntimeException('Firebase no devolvió un token de acceso.');
            return $response['access_token'];
        });
    }

    private function base64Url(string $value): string
    {
        return rtrim(strtr(base64_encode($value), '+/', '-_'), '=');
    }
}
