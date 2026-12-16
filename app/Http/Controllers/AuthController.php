<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function showLogin(): View|RedirectResponse
    {
        if (Auth::check()) {
            return redirect()->route('dashboard');
        }

        return view('auth.login');
    }

    public function login(Request $request): RedirectResponse
    {
        $rules = [
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ];

        if (config('recaptchav3.secret') && config('recaptchav3.sitekey')) {
            $rules['g-recaptcha-response'] = ['required', 'recaptchav3:login,0.5'];
        }

        $credentials = $request->validate($rules, [
            'g-recaptcha-response.required' => 'No se pudo generar la verificación de seguridad. Habilita JavaScript y vuelve a intentarlo.',
            'g-recaptcha-response.recaptchav3' => 'La verificación anti-robot falló. Vuelve a intentarlo.',
        ]);

        $throttleKey = 'admin-login:'.strtolower($credentials['email']).'|'.$request->ip();

        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            $seconds = RateLimiter::availableIn($throttleKey);

            return back()
                ->withErrors(['email' => 'Demasiados intentos de acceso. Inténtalo de nuevo en '.$seconds.' segundos.'])
                ->onlyInput('email');
        }

        $matchedUsers = User::with('role')
            ->where('email', $credentials['email'])
            ->where('is_active', true)
            ->get()
            ->filter(fn (User $user) => Hash::check($credentials['password'], $user->password))
            ->values();

        if ($matchedUsers->isEmpty()) {
            RateLimiter::hit($throttleKey, 120);

            return back()
                ->withErrors(['email' => 'Las credenciales no coinciden o el usuario esta inactivo.'])
                ->onlyInput('email');
        }

        RateLimiter::clear($throttleKey);

        if ($matchedUsers->count() === 1) {
            Auth::login($matchedUsers->first(), $request->boolean('remember'));
            $request->session()->regenerate();

            return redirect()->intended(route('dashboard'));
        }

        $request->session()->put([
            'login.pending_user_ids' => $matchedUsers->pluck('id')->all(),
            'login.remember' => $request->boolean('remember'),
            'login.expires_at' => now()->addMinutes(5)->timestamp,
        ]);

        return redirect()->route('login.select-user');
    }

    public function showSelectUser(Request $request): View|RedirectResponse
    {
        if (Auth::check()) {
            return redirect()->route('dashboard');
        }

        $pendingIds = $request->session()->get('login.pending_user_ids', []);
        $expiresAt = (int) $request->session()->get('login.expires_at', 0);

        if (empty($pendingIds) || $expiresAt < now()->timestamp) {
            $request->session()->forget(['login.pending_user_ids', 'login.remember', 'login.expires_at']);

            return redirect()->route('login')
                ->withErrors(['email' => 'La sesión de selección expiró. Inicia sesión nuevamente.']);
        }

        $users = User::with('role')
            ->whereIn('id', $pendingIds)
            ->where('is_active', true)
            ->orderBy('name')
            ->get();

        if ($users->isEmpty()) {
            $request->session()->forget(['login.pending_user_ids', 'login.remember', 'login.expires_at']);

            return redirect()->route('login');
        }

        return view('auth.select-user', ['users' => $users]);
    }

    public function selectUser(Request $request): RedirectResponse
    {
        $pendingIds = $request->session()->get('login.pending_user_ids', []);
        $expiresAt = (int) $request->session()->get('login.expires_at', 0);

        if (empty($pendingIds) || $expiresAt < now()->timestamp) {
            $request->session()->forget(['login.pending_user_ids', 'login.remember', 'login.expires_at']);

            return redirect()->route('login')
                ->withErrors(['email' => 'La sesión de selección expiró. Inicia sesión nuevamente.']);
        }

        $validated = $request->validate([
            'user_id' => ['required', 'integer', 'in:'.implode(',', $pendingIds)],
        ]);

        $user = User::where('id', $validated['user_id'])
            ->where('is_active', true)
            ->first();

        if (! $user) {
            return redirect()->route('login')
                ->withErrors(['email' => 'El usuario seleccionado no está disponible.']);
        }

        $remember = (bool) $request->session()->get('login.remember', false);
        $request->session()->forget(['login.pending_user_ids', 'login.remember', 'login.expires_at']);

        Auth::login($user, $remember);
        $request->session()->regenerate();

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
