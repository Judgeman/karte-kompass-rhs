<?php

namespace App\Notifications;

use App\Support\Mailing;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class AccessRequested extends Notification
{
    public function __construct(private readonly string $name) {}

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        // Der Name kommt von außen und soll in der E-Mail keine Links oder Formatierung erzeugen
        $name = trim(preg_replace("/[^\pL\pN'\-]+/u", ' ', $this->name)) ?: 'Jemand';

        return (new MailMessage)
            ->subject('Neue Anfrage auf der Freigabeliste')
            ->greeting('Hallo!')
            ->line($name.' möchte Zugang zu '.config('app.name').' und wartet auf deine Freigabe.')
            ->action('Zur Freigabeliste', Mailing::url('admin.users.index'));
    }
}
