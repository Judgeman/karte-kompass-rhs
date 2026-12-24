<?php

namespace App\Notifications;

use App\Support\Mailing;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class AccountApproved extends Notification
{
    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Dein Zugang ist freigegeben')
            ->greeting('Hallo!')
            ->line('Dein Konto bei '.config('app.name').' ist freigegeben. Du kannst dich jetzt anmelden und Aufgaben lösen.')
            ->action('Anmelden', Mailing::url('login'));
    }
}
