<?php

namespace App\Http\Controllers;

use App\Models\Gym;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function loginForm(): View
    {
        return view('auth.login', [
            'authTab' => request()->query('tipo') === 'cliente' ? 'client' : 'owner',
            'clientGyms' => Gym::query()->whereHas('members.user')->orderBy('name')->get(['id', 'name', 'slug']),
            'selectedGym' => request()->query('negocio', old('gym_slug')),
        ]);
    }

    public function registerForm(): View
    {
        return view('auth.register', [
            'authTab' => request()->query('tipo') === 'cliente' ? 'client' : 'owner',
            'clientGyms' => Gym::query()->whereHas('members', fn ($query) => $query->whereNotNull('portal_code_hash'))->orderBy('name')->get(['id', 'name', 'slug']),
            'selectedGym' => request()->query('negocio', old('gym_slug')),
        ]);
    }

    public function register(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'owner_name' => ['required', 'string', 'max:120'],
            'gym_name' => ['required', 'string', 'max:160'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:10', 'confirmed'],
        ]);

        $user = DB::transaction(function () use ($data) {
            $slug = Str::slug($data['gym_name']);
            $slug = $slug.'-'.Str::lower(Str::random(6));
            $gym = Gym::create([
                'name' => $data['gym_name'],
                'slug' => $slug,
                'subscription_plan' => 'basic',
                'billing_period' => 'monthly',
                'subscription_amount' => config('subscription_plans.basic.monthly_price'),
                'subscription_status' => 'pending_selection',
            ]);

            return User::create([
                'gym_id' => $gym->id,
                'name' => $data['owner_name'],
                'email' => $data['email'],
                'password' => Hash::make($data['password']),
                'role' => 'owner',
            ]);
        });

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route('subscription.choose')->with('status', 'Cuenta creada. Elige un plan para continuar con la configuración del gimnasio.');
    }

    public function login(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'account_type' => ['required', 'in:owner,client'],
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
            'gym_slug' => ['required_if:account_type,client', 'nullable', 'string', 'exists:gyms,slug'],
        ]);
        $credentials = ['email' => $data['email'], 'password' => $data['password']];
        if (! Auth::attempt($credentials, $request->boolean('remember'))) {
            throw ValidationException::withMessages(['email' => 'Los datos de acceso no son correctos.']);
        }

        if (Auth::user()->role !== $data['account_type']) {
            Auth::logout();
            throw ValidationException::withMessages(['email' => 'El correo o la contraseña no corresponden a esta pestaña.']);
        }

        if ($data['account_type'] === 'client' && Auth::user()->gym?->slug !== $data['gym_slug']) {
            Auth::logout();
            throw ValidationException::withMessages(['gym_slug' => 'La cuenta no pertenece al negocio seleccionado.']);
        }

        $request->session()->regenerate();

        if (Auth::user()->role === 'client') return redirect()->route('client.dashboard');
        return redirect()->intended(route('dashboard'));
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return redirect()->route('login');
    }
}
