<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Support\Journal;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    /** Tentatives autorisées par adresse e-mail + IP avant blocage temporaire. */
    private const TENTATIVES = 5;

    private const BLOCAGE_SECONDES = 900;

    public function formulaire()
    {
        if (Auth::check() && (Auth::user()->role ?? null) === 'admin') {
            return redirect()->route('admin.dashboard');
        }

        return view('admin.auth.login');
    }

    public function connexion(Request $request)
    {
        $data = $request->validate([
            'email' => ['required', 'string', 'email', 'max:190'],
            'password' => ['required', 'string', 'max:200'],
        ]);

        $cle = 'admin-login:'.Str::lower($data['email']).'|'.$request->ip();
        $cleIp = 'admin-login-ip:'.$request->ip();

        if (RateLimiter::tooManyAttempts($cle, self::TENTATIVES) || RateLimiter::tooManyAttempts($cleIp, self::TENTATIVES * 4)) {
            $attente = max(RateLimiter::availableIn($cle), RateLimiter::availableIn($cleIp));
            Journal::admin('connexion.bloquee', null, 'echec', 'Trop de tentatives de connexion.', ['attente_s' => $attente]);

            throw ValidationException::withMessages([
                'email' => 'Trop de tentatives. Réessayez dans '.max(1, (int) ceil($attente / 60)).' minute(s).',
            ]);
        }

        $ok = Auth::attempt(['email' => $data['email'], 'password' => $data['password'], 'role' => 'admin'], $request->boolean('remember'));

        if (! $ok) {
            RateLimiter::hit($cle, self::BLOCAGE_SECONDES);
            RateLimiter::hit($cleIp, self::BLOCAGE_SECONDES);
            Journal::admin('connexion.echec', null, 'echec', 'Identifiants refusés.');

            throw ValidationException::withMessages([
                'email' => 'Adresse e-mail ou mot de passe incorrect.',
            ]);
        }

        RateLimiter::clear($cle);
        $request->session()->regenerate();
        Journal::admin('connexion', Auth::user());

        return redirect()->intended(route('admin.dashboard'));
    }

    public function deconnexion(Request $request)
    {
        Journal::admin('deconnexion', Auth::user());
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('admin.login')->with('status', 'Vous êtes déconnecté.');
    }
}
