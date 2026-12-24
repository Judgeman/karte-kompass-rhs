<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Support\Mailing;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Throwable;

class MailSettingsController extends Controller
{
    public function edit(): View
    {
        $settings = Mailing::settings();
        $hasPassword = filled($settings['password'] ?? null);
        // Das Passwort geht nie zurück an den Browser
        unset($settings['password']);

        return view('admin.mail-settings', [
            'settings' => $settings,
            'hasPassword' => $hasPassword,
            'configured' => Mailing::isConfigured(),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'host' => ['required', 'string', 'max:255', 'regex:/^[A-Za-z0-9.\-]+$/'],
            'port' => ['required', 'integer', 'between:1,65535'],
            'encryption' => ['required', Rule::in(['starttls', 'smtps', 'none'])],
            'username' => ['nullable', 'string', 'max:255'],
            'password' => ['nullable', 'string', 'max:255'],
            'from_address' => ['required', 'string', 'email', 'max:255'],
            'from_name' => ['required', 'string', 'max:255'],
        ], ['host.regex' => 'Gib nur den Servernamen an, zum Beispiel smtp.example.com.']);

        $data['port'] = (int) $data['port'];
        $data['username'] ??= null;
        $data['password'] = $data['username'] === null ? null : ($data['password'] ?? $this->storedPassword($data));

        Mailing::save($data);

        return redirect()->route('admin.mail.edit')
            ->with('status', 'E-Mail-Einstellungen gespeichert. Schick dir am besten gleich eine Testnachricht.');
    }

    public function destroy(): RedirectResponse
    {
        Mailing::forget();

        return redirect()->route('admin.mail.edit')->with('status', 'E-Mail-Einstellungen gelöscht.');
    }

    public function test(Request $request): RedirectResponse
    {
        $recipient = $request->user()->email;

        try {
            Mailing::sendTest($recipient);
        } catch (Throwable $exception) {
            return redirect()->route('admin.mail.edit')
                ->with('error', 'Der Versand ist gescheitert. Meldung des Servers: '.$exception->getMessage());
        }

        return redirect()->route('admin.mail.edit')->with('status', "Testnachricht an {$recipient} verschickt.");
    }

    /**
     * Ein leeres Feld behält das gespeicherte Passwort, aber nur für denselben Server und Benutzer.
     * Sonst ließe es sich an einen fremden Server schicken und dort auslesen.
     *
     * @param  array<string, mixed>  $data
     */
    private function storedPassword(array $data): string
    {
        $stored = Mailing::settings();

        if (filled($stored['password'] ?? null)
            && $stored['host'] === $data['host']
            && $stored['username'] === $data['username']) {
            return $stored['password'];
        }

        throw ValidationException::withMessages([
            'password' => $stored
                ? 'Du hast Server oder Benutzername geändert. Gib das Passwort bitte neu ein.'
                : 'Zum Benutzernamen fehlt noch das Passwort.',
        ]);
    }
}
