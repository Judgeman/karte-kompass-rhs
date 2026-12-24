<?php

namespace App\Console\Commands;

use App\Support\Mailing;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Throwable;

#[Signature('app:test-mail {email : Empfänger der Testnachricht}')]
#[Description('Verschickt eine Testnachricht, um die SMTP-Einstellungen zu prüfen')]
class TestMail extends Command
{
    public function handle(): int
    {
        try {
            Mailing::sendTest($this->argument('email'));
        } catch (Throwable $exception) {
            $this->error('Versand gescheitert: '.$exception->getMessage());

            return self::FAILURE;
        }

        $mailer = config('mail.default');
        $this->info($mailer === 'log'
            ? 'Der E-Mail-Versand ist nicht eingerichtet: Die Nachricht steht nur in storage/logs und wurde nicht verschickt.'
            : "Testnachricht über \"{$mailer}\" verschickt.");

        return self::SUCCESS;
    }
}
