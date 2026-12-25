<?php

namespace App\Support;

use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;

/** Bringt die Datenbank nach dem Hochladen einer neuen Version auf deren Stand, ohne Kommandozeile. */
final class DatabaseUpdate
{
    /** @return list<string> Migrationen, die noch fehlen */
    public function pending(): array
    {
        $migrator = app('migrator');
        $files = array_keys($migrator->getMigrationFiles(database_path('migrations')));

        return array_values(array_diff($files, $migrator->getRepository()->getRan()));
    }

    /** Bei anderen Datenbanken als SQLite muss sich der Admin selbst um die Sicherung kümmern. */
    public function canBackUp(): bool
    {
        return DB::getDriverName() === 'sqlite' && is_file((string) DB::getDatabaseName());
    }

    /**
     * Ein zweiter gleichzeitiger Aufruf, etwa durch einen Doppelklick, tut nichts.
     *
     * @return string|null Pfad der Sicherung, relativ zum Projektordner
     */
    public function run(): ?string
    {
        $lock = Cache::lock('database-update', 300);

        if (! $lock->get()) {
            return null;
        }

        try {
            if ($this->pending() === []) {
                return null;
            }

            $backup = $this->canBackUp() ? $this->backUp() : null;
            Artisan::call('migrate', ['--force' => true]);
            // Per SFTP hochgeladene Vorlagen können ältere Zeitstempel haben als ihre übersetzte Fassung
            Artisan::call('view:clear');

            return $backup;
        } finally {
            $lock->release();
        }
    }

    private function backUp(): string
    {
        $path = 'storage/app/backups/datenbank-'.now()->format('Y-m-d-His').'.sqlite';
        File::ensureDirectoryExists(dirname(base_path($path)));
        // Anders als eine Dateikopie ist das auch dann vollständig, wenn gerade jemand schreibt
        DB::statement('VACUUM INTO ?', [base_path($path)]);

        return $path;
    }
}
