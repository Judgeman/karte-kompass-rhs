<?php

namespace App\Support;

use Illuminate\Support\Facades\Log;
use Throwable;

final class Mailing
{
    /** Ob E-Mails wirklich verschickt werden. "log" schreibt sie nur ins Protokoll. */
    public static function isConfigured(): bool
    {
        return config('mail.default') !== 'log';
    }

    /**
     * Führt den Versand aus. Ein Fehler wird protokolliert, bricht aber die Seite nicht ab.
     * Liefert false, wenn der Versand gescheitert ist.
     */
    public static function attempt(callable $send): bool
    {
        try {
            $send();

            return true;
        } catch (Throwable $exception) {
            Log::error('E-Mail konnte nicht verschickt werden: '.$exception->getMessage());

            return false;
        }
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
