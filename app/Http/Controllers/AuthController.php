<?php

namespace App\Http\Controllers;

use App\Models\Invitation;
use App\Models\User;
use App\Notifications\AccessRequested;
use App\Support\Mailing;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AuthController extends Controller
{
    private const MAX_LOGIN_ATTEMPTS = 5;

    public function showLogin(): View
    {
        return view('auth.login');
    }

    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'string', 'email'],
            'password' => ['required', 'string'],
        ]);

        $key = 'login:'.Str::lower($credentials['email']).'|'.$request->ip();

        if (RateLimiter::tooManyAttempts($key, self::MAX_LOGIN_ATTEMPTS)) {
            throw ValidationException::withMessages([
                'email' => 'Zu viele Versuche. Bitte warte '.RateLimiter::availableIn($key).' Sekunden.',
            ]);
        }

        $pending = false;
        $loggedIn = Auth::attemptWhen($credentials, function (User $user) use (&$pending) {
            $pending = ! $user->isApproved();

            return ! $pending;
        }, $request->boolean('remember'));

        if (! $loggedIn) {
            RateLimiter::hit($key);

            throw ValidationException::withMessages([
                'email' => $pending
                    ? 'Dein Konto wartet noch auf die Freigabe durch einen Admin.'
                    : 'E-Mail-Adresse oder Passwort stimmt nicht.',
            ]);
        }

        RateLimiter::clear($key);
        $request->session()->regenerate();

        return redirect()->intended(route('categories.index'));
    }

    public function showRegister(): View
    {
        return view('auth.register');
    }

    /** Mit gültigem Einmal-Code ist das Konto sofort aktiv, ohne Code kommt es auf die Freigabeliste. */
    public function register(Request $request): RedirectResponse
    {
        $data = $request->validate([
            ...self::accountRules(),
            'code' => ['nullable', 'string', 'max:50'],
        ]);
        $code = $data['code'] ?? null;

        $user = DB::transaction(function () use ($data, $code) {
            $user = User::create($data);

            if ($code !== null) {
                if (! Invitation::redeem($code, $user)) {
                    // Die Ausnahme macht auch das Anlegen des Kontos rückgängig
                    throw ValidationException::withMessages([
                        'code' => 'Diesen Code gibt es nicht oder er wurde schon benutzt.',
                    ]);
                }
                $user->forceFill(['approved_at' => now()])->save();
            }

            return $user;
        });

        if (! $user->isApproved()) {
            $this->notifyAdmins($user);

            return redirect()->route('login')
                ->with('status', 'Danke! Du stehst auf der Freigabeliste. Sobald ein Admin dich freigibt, kannst du dich anmelden.');
        }

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route('categories.index');
    }

    private function notifyAdmins(User $user): void
    {
        if (! Mailing::isConfigured()) {
            return;
        }

        // Höchstens zehn Nachrichten pro Stunde, damit niemand die Postfächer der Admins fluten kann
        RateLimiter::attempt('access-requested', 10, fn () => Mailing::attempt(
            fn () => Notification::send(User::where('is_admin', true)->get(), new AccessRequested($user->name))
        ), 3600);
    }

    /** @return array<string, mixed> */
    public static function accountRules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users'],
            'password' => ['required', 'confirmed', Password::min(8)],
        ];
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('welcome');
    }
}
