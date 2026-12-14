<?php

namespace App\Http\Controllers;

use App\Models\Gym;
use App\Models\Member;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class MemberPortalAuthController extends Controller
{
    public function registerForm(): View
    {
        return view('auth.register', [
            'authTab' => 'client',
            'clientGyms' => Gym::query()->whereHas('members', fn ($query) => $query->whereNotNull('portal_code_hash'))->orderBy('name')->get(['id', 'name', 'slug']),
            'selectedGym' => request()->query('negocio', old('gym_slug')),
        ]);
    }

    public function register(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'gym_slug' => ['required', 'string', 'max:180'],
            'access_code' => ['required', 'string', 'min:8', 'max:40'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:10', 'confirmed'],
        ]);

        $user = DB::transaction(function () use ($data) {
            $gym = Gym::where('slug', $data['gym_slug'])->first();
            $member = $gym?->members()->whereNotNull('portal_code_hash')->get()
                ->first(fn (Member $candidate) => Hash::check($data['access_code'], $candidate->portal_code_hash));

            if (! $member || $member->user()->exists()) {
                throw ValidationException::withMessages(['access_code' => 'El gimnasio o el código de acceso no son válidos. Pide al gimnasio que genere uno nuevo.']);
            }

            $member = $gym->members()->lockForUpdate()->findOrFail($member->id);
            if (! $member->portal_code_hash || ! Hash::check($data['access_code'], $member->portal_code_hash) || $member->user()->exists()) {
                throw ValidationException::withMessages(['access_code' => 'El código ya fue utilizado. Pide al gimnasio que genere uno nuevo.']);
            }

            $user = User::create([
                'gym_id' => $gym->id,
                'member_id' => $member->id,
                'name' => $member->name,
                'email' => $data['email'],
                'password' => Hash::make($data['password']),
                'role' => 'client',
            ]);
            $member->update(['portal_code_hash' => null]);

            return $user;
        });

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route('client.dashboard')->with('status', 'Tu cuenta quedó vinculada a tu membresía.');
    }
}
