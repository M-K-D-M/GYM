<?php

namespace App\Http\Controllers;

use App\Models\Gym;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Illuminate\View\View;

class BusinessProfileController extends Controller
{
    private const DAYS = ['monday', 'tuesday', 'wednesday', 'thursday', 'friday', 'saturday', 'sunday'];

    private function gym(Request $request): Gym
    {
        return $request->user()->gym ?? abort(403, 'Esta cuenta no está asociada a un gimnasio.');
    }

    public function edit(Request $request): View
    {
        $gym = $this->gym($request);
        $openingHours = $gym->opening_hours ?? [];
        foreach (self::DAYS as $day) {
            $openingHours[$day] ??= [
                'closed' => $day === 'sunday',
                'opens_at' => $day === 'sunday' ? null : '06:00',
                'closes_at' => $day === 'sunday' ? null : '22:00',
            ];
        }

        return view('business.setup', [
            'gym' => $gym,
            'openingHours' => $openingHours,
            'days' => [
                'monday' => 'Lunes', 'tuesday' => 'Martes', 'wednesday' => 'Miércoles',
                'thursday' => 'Jueves', 'friday' => 'Viernes', 'saturday' => 'Sábado', 'sunday' => 'Domingo',
            ],
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $rules = [
            'name' => ['required', 'string', 'max:160'],
            'logo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'brand_primary' => ['required', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'brand_sidebar' => ['required', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'brand_background' => ['required', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'brand_background_secondary' => ['required', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'background_mode' => ['required', 'in:solid,gradient'],
            'services' => ['sometimes', 'array', 'max:20'],
            'services.*.name' => ['required', 'string', 'max:120'],
            'services.*.price' => ['required', 'numeric', 'min:0', 'max:1000000'],
            'services.*.duration_minutes' => ['required', 'integer', 'min:5', 'max:480'],
            'opening_hours' => ['required', 'array', 'size:7'],
            'points_per_visit' => ['required', 'integer', 'min:1', 'max:100'],
            'reward_points_threshold' => ['required', 'integer', 'min:1', 'max:10000'],
            'reward_description' => ['required', 'string', 'max:160'],
        ];

        foreach (self::DAYS as $day) {
            $rules["opening_hours.$day"] = ['required', 'array'];
            $rules["opening_hours.$day.closed"] = ['nullable', 'boolean'];
            $rules["opening_hours.$day.opens_at"] = ['nullable', "required_unless:opening_hours.$day.closed,1", 'date_format:H:i'];
            $rules["opening_hours.$day.closes_at"] = ['nullable', "required_unless:opening_hours.$day.closed,1", 'date_format:H:i', "after:opening_hours.$day.opens_at"];
        }

        $data = $request->validate($rules, [
            'opening_hours.*.closes_at.after' => 'La hora de cierre debe ser posterior a la hora de apertura.',
            'services.*.name.required' => 'Escribe el nombre de cada servicio o elimina la fila vacía.',
        ]);

        $gym = $this->gym($request);
        $logoPath = $gym->logo_path;

        if ($request->hasFile('logo')) {
            $directory = public_path('uploads/gym-logos');
            File::ensureDirectoryExists($directory);
            $file = $request->file('logo');
            $filename = Str::uuid().'.'.$file->extension();
            $file->move($directory, $filename);
            $logoPath = 'uploads/gym-logos/'.$filename;
        }

        $hours = [];
        foreach (self::DAYS as $day) {
            $hours[$day] = [
                'closed' => (bool) ($data['opening_hours'][$day]['closed'] ?? false),
                'opens_at' => $data['opening_hours'][$day]['opens_at'] ?? null,
                'closes_at' => $data['opening_hours'][$day]['closes_at'] ?? null,
            ];
        }

        $services = collect($data['services'] ?? [])->map(fn (array $service) => [
            'name' => trim($service['name']),
            'price' => round((float) $service['price'], 2),
            'duration_minutes' => (int) $service['duration_minutes'],
        ])->values()->all();

        $gym->update([
            'name' => $data['name'],
            'logo_path' => $logoPath,
            'brand_primary' => strtolower($data['brand_primary']),
            'brand_sidebar' => strtolower($data['brand_sidebar']),
            'brand_background' => strtolower($data['brand_background']),
            'brand_background_secondary' => strtolower($data['brand_background_secondary']),
            'background_mode' => $data['background_mode'],
            'services' => $services,
            'opening_hours' => $hours,
            'points_per_visit' => (int) $data['points_per_visit'],
            'reward_points_threshold' => (int) $data['reward_points_threshold'],
            'reward_description' => trim($data['reward_description']),
        ]);

        if ($gym->subscription_status === 'pending_selection') {
            return redirect()->route('subscription.choose')->with('status', 'Tu negocio quedó personalizado. Ahora elige el plan para continuar.');
        }

        return redirect()->route('dashboard')->with('status', 'La imagen, los servicios y los horarios de tu negocio se actualizaron.');
    }
}
