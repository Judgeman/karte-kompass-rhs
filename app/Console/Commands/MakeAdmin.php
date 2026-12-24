<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('app:make-admin {email : E-Mail-Adresse eines registrierten Benutzers}')]
#[Description('Gibt einem registrierten Benutzer Admin-Rechte')]
class MakeAdmin extends Command
{
    public function handle(): int
    {
        $user = User::firstWhere('email', $this->argument('email'));

        if (! $user) {
            $this->error('Kein Benutzer mit dieser E-Mail-Adresse. Bitte zuerst auf der Webseite registrieren.');

            return self::FAILURE;
        }

        $user->forceFill(['is_admin' => true, 'approved_at' => $user->approved_at ?? now()])->save();
        $this->info("{$user->name} ist jetzt Admin.");

        return self::SUCCESS;
    }
}
