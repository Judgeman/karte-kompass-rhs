<?php

namespace App\Support;

use App\Models\Setting;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;

/**
 * E-Mail-Versand. Die Einstellungen aus der Verwaltung haben Vorrang vor der .env.
 */
final class Mailing
{
    private const KEY = 'mail';

    /**
     * @return array{host: string, port: int, encryption: string, username: ?string, password: ?string, from_address: string, from_name: string}|null
     *                                                                                                                                                null, wenn in der Verwaltung nichts gespeichert ist
     */
    public static function settings(): ?array
    {
        try {
            return Setting::find(self::KEY)?->value;
        } catch (DecryptException) {
            Log::error('Die E-Mail-Einstellungen lassen sich nicht entschlüsseln, vermutlich hat sich APP_KEY geändert. Bitte neu speichern.');

            return null;
        }
    }

    /** @param array<string, mixed> $settings */
    public static function save(array $settings): void
    {
        // Ersetzen statt ändern: Ein nicht mehr entschlüsselbarer alter Wert würde beim Ändern stören
        DB::transaction(function () use ($settings) {
            Setting::whereKey(self::KEY)->delete();
            Setting::create(['key' => self::KEY, 'value' => $settings]);
        });
    }

    public static function forget(): void
    {
        Setting::destroy(self::KEY);
    }

    /** Ob E-Mails wirklich verschickt werden. "log" schreibt sie nur ins Protokoll. */
    public static function isConfigured(): bool
    {
        return self::settings() !== null || config('mail.default') !== 'log';
    }

    /**
     * Führt den Versand mit den gespeicherten Einstellungen aus. Fehler werden durchgereicht.
     */
    public static function send(callable $send): void
    {
        if ($settings = self::settings()) {
            config([
                'mail.default' => 'smtp',
                'mail.mailers.smtp' => [
                    'transport' => 'smtp',
                    'scheme' => $settings['encryption'] === 'smtps' ? 'smtps' : 'smtp',
                    // Bei "starttls" lieber abbrechen als das Passwort unverschlüsselt senden
                    'require_tls' => $settings['encryption'] === 'starttls',
                    'auto_tls' => $settings['encryption'] !== 'none',
                    'host' => $settings['host'],
                    'port' => $settings['port'],
                    'username' => $settings['username'],
                    'password' => $settings['password'],
                    'timeout' => 10,
                    'local_domain' => parse_url((string) config('app.url'), PHP_URL_HOST),
                ],
                'mail.from' => ['address' => $settings['from_address'], 'name' => $settings['from_name']],
            ]);
            // Eine schon aufgebaute Verbindung hätte noch die alten Werte
            Mail::purge('smtp');
        }

        $send();
    }

    /**
     * Wie send(), aber ein Fehler wird nur protokolliert und bricht die Seite nicht ab.
     * Liefert false, wenn der Versand gescheitert ist.
     */
    public static function attempt(callable $send): bool
    {
        try {
            self::send($send);

            return true;
        } catch (Throwable $exception) {
            Log::error('E-Mail konnte nicht verschickt werden: '.$exception->getMessage());

            return false;
        }
    }

    public static function sendTest(string $recipient): void
    {
        self::send(fn () => Mail::raw(
            'Der E-Mail-Versand von '.config('app.name').' funktioniert.',
            fn ($message) => $message->to($recipient)->subject('Testnachricht'),
        ));
    }

    /**
     * Link für E-Mails. Nutzt immer APP_URL statt der Adresse aus der Anfrage, damit niemand
     * mit einem gefälschten Host-Header Links auf fremde Seiten verschicken lassen kann.
     */
    public static function url(string $route, mixed $parameters = []): string
    {
        return rtrim(config('app.url'), '/').route($route, $parameters, false);
    }
}
