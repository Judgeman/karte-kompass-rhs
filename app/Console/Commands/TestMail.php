<?php

namespace App\Console\Commands;

use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Mail;
use Throwable;

#[Signature('app:test-mail {email : Empfänger der Testnachricht}')]
#[Description('Verschickt eine Testnachricht, um die SMTP-Einstellungen zu prüfen')]
class TestMail extends Command
{
    public function handle(): int
    {
        try {
            Mail::raw('Der E-Mail-Versand von '.config('app.name').' funktioniert.', fn ($message) => $message
                ->to($this->argument('email'))
                ->subject('Testnachricht'));
        } catch (Throwable $exception) {
            $this->error('Versand gescheitert: '.$exception->getMessage());

            return self::FAILURE;
        }

        $mailer = config('mail.default');
        $this->info($mailer === 'log'
            ? 'MAIL_MAILER steht auf "log": Die Nachricht steht nur in storage/logs und wurde nicht verschickt.'
            : "Testnachricht über \"{$mailer}\" verschickt.");

        return self::SUCCESS;
    }
}
