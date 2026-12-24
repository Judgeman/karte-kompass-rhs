<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Support\Mailing;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class PasswordResetController extends Controller
{
    public function showRequest(): View
    {
        return view('auth.forgot-password');
    }

    public function sendLink(Request $request): RedirectResponse
    {
        $data = $request->validate(['email' => ['required', 'string', 'email']]);

        Mailing::attempt(fn () => Password::sendResetLink($data));

        // Immer dieselbe Antwort, damit niemand herausfindet, wer hier ein Konto hat
        return back()->with('status', 'Wenn es zu dieser Adresse ein Konto gibt, bekommst du gleich eine E-Mail mit einem Link. Kommt nichts an, schau im Spam-Ordner nach oder wende dich an deinen Admin.');
    }

    public function showReset(Request $request, string $token): View
    {
        return view('auth.reset-password', ['token' => $token, 'email' => $request->query('email')]);
    }

    public function reset(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'token' => ['required', 'string'],
            'email' => ['required', 'string', 'email'],
            'password' => AuthController::accountRules()['password'],
        ]);

        $status = Password::reset($data, function (User $user, string $password) {
            $user->forceFill(['password' => $password, 'remember_token' => Str::random(60)])->save();

            // Andere Geräte abmelden, falls jemand das alte Passwort kannte
            if (config('session.driver') === 'database') {
                DB::table(config('session.table'))->where('user_id', $user->id)->delete();
            }
        });

        if ($status !== Password::PasswordReset) {
            throw ValidationException::withMessages([
                'email' => 'Der Link ist abgelaufen oder passt nicht zu dieser Adresse. Fordere bitte einen neuen an.',
            ]);
        }

        return redirect()->route('login')->with('status', 'Dein Passwort ist geändert. Du kannst dich jetzt anmelden.');
    }
}
