<?php

namespace App\Support;

use ArrayIterator;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use PDO;
use PharData;
use RuntimeException;
use Throwable;

/** Sicherungen von Datenbank und Folienbildern als Zip-Dateien in storage/app/backups. */
final class Backups
{
    public const NAME = '/^(?:sicherung|datenbank)-\d{4}-\d{2}-\d{2}-\d{6}(?:-auto)?\.(?:zip|sqlite)$/';

    /** So viele automatische Sicherungen bleiben erhalten, eigene löscht nur der Admin. */
    private const KEEP_AUTOMATIC = 10;

    private const DATABASE = 'datenbank.sqlite';

    private const IMAGES = 'folien';

    /** Andere Datenbanken als SQLite muss der Admin selbst sichern. */
    public function includesDatabase(): bool
    {
        return DB::getDriverName() === 'sqlite' && is_file((string) DB::getDatabaseName());
    }

    /** @return list<array{name: string, time: Carbon, size: int, automatic: bool}> neueste zuerst */
    public function all(): array
    {
        return collect(File::isDirectory($this->folder()) ? File::files($this->folder()) : [])
            ->filter(fn ($file) => preg_match(self::NAME, $file->getFilename()))
            ->map(fn ($file) => [
                'name' => $file->getFilename(),
                'time' => Carbon::createFromFormat('Y-m-d-His', (string) preg_replace('/^\D+-|(-auto)?\.\w+$/', '', $file->getFilename())),
                'size' => $file->getSize(),
                'automatic' => str_contains($file->getFilename(), '-auto') || $file->getExtension() === 'sqlite',
            ])
            ->sortByDesc(fn (array $backup) => $backup['time'])->values()->all();
    }

    public function path(string $name): ?string
    {
        $path = "{$this->folder()}/{$name}";

        return preg_match(self::NAME, $name) && is_file($path) ? $path : null;
    }

    /** @return string Pfad der Sicherung, relativ zum Projektordner */
    public function create(bool $automatic = false): string
    {
        File::ensureDirectoryExists($this->folder());
        $time = now();
        do {
            $name = 'sicherung-'.$time->format('Y-m-d-His').($automatic ? '-auto' : '').'.zip';
            $time = $time->addSecond();
        } while (is_file("{$this->folder()}/{$name}"));

        $part = "{$this->folder()}/teil-".bin2hex(random_bytes(6));
        try {
            $files = [];
            if ($this->includesDatabase()) {
                $this->copyDatabase("{$part}.sqlite");
                $files[self::DATABASE] = "{$part}.sqlite";
            }
            foreach (File::isDirectory($this->imageFolder()) ? File::files($this->imageFolder()) : [] as $image) {
                $files[self::IMAGES."/{$image->getFilename()}"] = $image->getPathname();
            }
            if ($files === []) {
                throw new RuntimeException('Es gibt nichts zu sichern.');
            }
            $zip = new PharData("{$part}.zip");
            $zip->buildFromIterator(new ArrayIterator($files));
            unset($zip);
            File::move("{$part}.zip", "{$this->folder()}/{$name}");
        } finally {
            File::delete(["{$part}.sqlite", "{$part}.zip"]);
        }
        if ($automatic) {
            $this->deleteOldest();
        }

        return "storage/app/backups/{$name}";
    }

    /** Anders als eine Dateikopie ist das auch dann vollständig, wenn gerade jemand schreibt. */
    public function copyDatabase(string $target): void
    {
        DB::statement('VACUUM INTO ?', [$target]);
    }

    /** Sichert vorher den jetzigen Stand. Fehlende Bilder kommen zurück, vorhandene bleiben unberührt. */
    public function restore(string $name): void
    {
        $path = $this->path($name) ?? throw new RuntimeException('Die Sicherung gibt es nicht mehr.');
        $work = "{$this->folder()}/teil-".bin2hex(random_bytes(6));
        File::ensureDirectoryExists($work);

        try {
            if (str_ends_with($name, '.zip')) {
                $this->unpack($path, $work);
            } else {
                File::copy($path, "{$work}/".self::DATABASE);
            }
            $database = is_file("{$work}/".self::DATABASE) ? "{$work}/".self::DATABASE : null;
            if ($database !== null) {
                if (! $this->includesDatabase()) {
                    throw new RuntimeException('Die Sicherung enthält eine SQLite-Datenbank, die App benutzt eine andere.');
                }
                $this->checkDatabase($database);
            }
            $this->create(automatic: true);

            File::ensureDirectoryExists($this->imageFolder());
            foreach (File::isDirectory("{$work}/images") ? File::files("{$work}/images") : [] as $image) {
                File::copy($image->getPathname(), "{$this->imageFolder()}/{$image->getFilename()}");
            }
            if ($database !== null) {
                $target = DB::getDatabaseName();
                DB::purge();
                FileSwap::replaceDatabase($database, $target);
            }
        } finally {
            File::deleteDirectory($work);
        }
    }

    public function delete(string $name): void
    {
        File::delete($this->path($name) ?? []);
    }

    private function unpack(string $path, string $work): void
    {
        try {
            $zip = new PharData($path);
        } catch (Throwable) {
            throw new RuntimeException('Die Sicherung ist beschädigt.');
        }
        if (isset($zip[self::DATABASE])) {
            File::copy($zip[self::DATABASE]->getPathname(), "{$work}/".self::DATABASE);
        }
        if (isset($zip[self::IMAGES]) || is_dir("phar://{$path}/".self::IMAGES)) {
            File::ensureDirectoryExists("{$work}/images");
            foreach (new PharData("phar://{$path}/".self::IMAGES) as $image) {
                // Nur Namen, wie die App sie selbst vergibt
                if (preg_match('/^[a-z0-9]+\.(?:jpg|png|webp|gif)$/', $image->getFilename())) {
                    File::copy($image->getPathname(), "{$work}/images/{$image->getFilename()}");
                }
            }
        }
    }

    private function checkDatabase(string $file): void
    {
        try {
            $database = new PDO("sqlite:{$file}", options: [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
            $intact = $database->query('PRAGMA integrity_check')->fetchColumn() === 'ok';
            $ran = $database->query('SELECT migration FROM migrations')->fetchAll(PDO::FETCH_COLUMN);
        } catch (Throwable) {
            $intact = false;
        }
        if (! $intact) {
            throw new RuntimeException('Die Datenbank in der Sicherung ist beschädigt.');
        }
        // Sperren und Anmeldungen von damals gelten nicht mehr
        $database->exec('DELETE FROM cache_locks');
        $database->exec('DELETE FROM sessions');
        if (array_diff($ran, array_keys(app('migrator')->getMigrationFiles(database_path('migrations')))) !== []) {
            throw new RuntimeException('Die Sicherung stammt aus einer neueren Version der App. Spiel zuerst das passende Update ein.');
        }
    }

    private function deleteOldest(): void
    {
        $automatic = array_filter($this->all(), fn (array $backup) => $backup['automatic']);
        foreach (array_slice($automatic, self::KEEP_AUTOMATIC) as $backup) {
            $this->delete($backup['name']);
        }
    }

    private function folder(): string
    {
        return storage_path('app/backups');
    }

    private function imageFolder(): string
    {
        return Storage::disk('local')->path(self::IMAGES);
    }
}
