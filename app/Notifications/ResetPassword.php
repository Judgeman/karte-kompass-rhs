<?php

namespace App\Notifications;

use App\Support\Mailing;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class ResetPassword extends Notification
{
    public function __construct(private readonly string $token) {}

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $minutes = config('auth.passwords.users.expire');

        return (new MailMessage)
            ->subject('Neues Passwort festlegen')
            ->greeting('Hallo!')
            ->line('Für dein Konto bei '.config('app.name').' wurde ein neues Passwort angefordert.')
            ->action('Neues Passwort festlegen', Mailing::url('password.reset', [
                'token' => $this->token,
                'email' => $notifiable->getEmailForPasswordReset(),
            ]))
            ->line("Der Link gilt {$minutes} Minuten.")
            ->line('Wenn du das nicht warst, musst du nichts tun. Dein Passwort bleibt dann unverändert.');
    }
}
