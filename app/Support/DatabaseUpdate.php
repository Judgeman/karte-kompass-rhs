<?php

namespace App\Support;

use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;

/** Bringt die Datenbank nach dem Hochladen einer neuen Version auf deren Stand, ohne Kommandozeile. */
final class DatabaseUpdate
{
    public function __construct(private readonly Backups $backups) {}

    /** @return list<string> Migrationen, die noch fehlen */
    public function pending(): array
    {
        $migrator = app('migrator');
        $files = array_keys($migrator->getMigrationFiles(database_path('migrations')));

        return array_values(array_diff($files, $migrator->getRepository()->getRan()));
    }

    /**
     * Ein zweiter gleichzeitiger Aufruf, etwa durch einen Doppelklick, tut nichts.
     *
     * @return string|null Pfad der Sicherung, relativ zum Projektordner
     */
    public function run(bool $backUp = true): ?string
    {
        $lock = Cache::lock('database-update', 300);

        if (! $lock->get()) {
            return null;
        }

        try {
            if ($this->pending() === []) {
                return null;
            }

            $backup = $backUp && $this->backups->includesDatabase() ? $this->backups->create(automatic: true) : null;
            Artisan::call('migrate', ['--force' => true]);
            // Per SFTP hochgeladene Vorlagen können ältere Zeitstempel haben als ihre übersetzte Fassung
            Artisan::call('view:clear');

            return $backup;
        } finally {
            $lock->release();
        }
    }
}
