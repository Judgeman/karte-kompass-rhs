<?php

namespace App\Support;

use FilesystemIterator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use PharData;
use RuntimeException;
use Throwable;

/**
 * Spielt ein Update-Paket ein. Gebaut wird es mit deploy/paket-bauen.php.
 *
 * Das Paket enthält alle Programmdateien und in paket.json deren Prüfsummen, ersetzt wird nur, was sich
 * unterscheidet. Den Austausch selbst übernimmt FileSwap.
 */
final class UpdatePackage
{
    public const APP = 'karte-kompass-rhs';

    public const MANIFEST = 'paket.json';

    /** So endet die Adresse, über die der Browser ein Update abschließt. FileSwap lässt nur sie durch. */
    public const FINISH_PATH = '/admin/aktualisieren/abschluss';

    private const MAX_BYTES = 100 * 1024 * 1024;

    public function __construct(
        private readonly Backups $backups,
        private readonly DatabaseUpdate $databaseUpdate,
        private ?string $base = null,
    ) {
        $this->base ??= base_path();
    }

    /** Daten und Einstellungen dieser Installation darf kein Paket anfassen. */
    public static function isAllowedPath(string $path): bool
    {
        return preg_match('#^(?!/)(?!.*(?:^|/)\.{1,2}(?:/|$))[^\\\\\x00-\x1f:]+(?<!/)$#', $path) === 1
            && ! str_contains($path, '//')
            && preg_match('#^(?:\.env(?!\.example$)|storage/|bootstrap/cache/|database/[^/]*\.sqlite|\.git/)#i', $path) === 0;
    }

    public function exists(): bool
    {
        return is_file($this->file());
    }

    /**
     * Nimmt das Paket in Teilen entgegen, weil viele Server nur kleine Uploads erlauben.
     *
     * @return int bisher angekommene Bytes
     */
    public function append(int $offset, string $content): int
    {
        File::ensureDirectoryExists($this->folder());
        $part = "{$this->folder()}/paket.teil";
        if ($offset === 0) {
            $this->discard();
        }
        clearstatcache(true, $part);
        $size = is_file($part) ? (int) filesize($part) : 0;
        // Kam die Antwort auf einen Teil nicht an, schickt der Browser ihn noch einmal
        if ($offset + strlen($content) === $size) {
            return $size;
        }
        if ($offset !== $size) {
            throw new RuntimeException('Beim Hochladen ist etwas durcheinandergekommen. Fang bitte noch einmal an.');
        }
        if ($size + strlen($content) > self::MAX_BYTES) {
            throw new RuntimeException('Die Datei ist zu groß für ein Update-Paket.');
        }
        if (file_put_contents($part, $content, FILE_APPEND) !== strlen($content)) {
            throw new RuntimeException('Das Paket ließ sich nicht speichern. Ist noch genug Platz auf dem Server?');
        }

        return $size + strlen($content);
    }

    public function completeUpload(): void
    {
        File::move("{$this->folder()}/paket.teil", $this->file());
        try {
            $this->manifest();
        } catch (RuntimeException $exception) {
            $this->discard();
            throw $exception;
        }
    }

    public function discard(): void
    {
        try {
            // Sonst merkt sich PHP den Inhalt für das nächste Paket unter demselben Namen
            PharData::unlinkArchive($this->file());
        } catch (Throwable) { /* Es gibt keins, oder es ist kein Zip */
        }
        File::delete([$this->file(), "{$this->folder()}/paket.teil", "{$this->folder()}/rolled-back.txt"]);
    }

    /**
     * Vergleicht das Paket mit der Installation, ohne etwas zu ändern.
     *
     * @return array{version: string, built: string, install: list<string>, added: list<string>, remove: list<string>,
     *     modified: list<string>, migrations: int, problems: list<string>, unwritable: list<string>}
     */
    public function plan(): array
    {
        $manifest = $this->manifest();
        $installed = $this->installed();
        $install = $added = $modified = [];

        foreach ($manifest['files'] as $path => $hash) {
            $current = is_file("{$this->base}/{$path}") ? hash_file('sha256', "{$this->base}/{$path}") : null;
            if ($current === $hash) {
                continue;
            }
            $install[] = $path;
            if ($current === null) {
                $added[] = $path;
            } elseif (isset($installed[$path]) && $installed[$path] !== $current) {
                $modified[] = $path;
            }
        }
        $remove = array_values(array_filter(
            array_keys(array_diff_key($installed, $manifest['files'])),
            fn (string $path) => self::isAllowedPath($path) && is_file("{$this->base}/{$path}"),
        ));

        $migrations = array_map(
            fn (string $path) => basename($path, '.php'),
            array_values(preg_grep('#^database/migrations/[^/]+\.php$#', array_keys($manifest['files']))),
        );
        $ran = DB::table('migrations')->pluck('migration')->all();

        $problems = [];
        if (version_compare($manifest['version'], config('app.version'), '<') || array_diff($ran, $migrations) !== []) {
            $problems[] = 'Das Paket ist älter als die laufende Version.';
        }
        if (version_compare(PHP_VERSION, $manifest['php'], '<')) {
            $problems[] = "Das Paket braucht PHP {$manifest['php']}, auf dem Server läuft ".PHP_VERSION.'.';
        }
        $unwritable = $this->unwritable([...$install, ...$remove]);
        if ($unwritable !== []) {
            $problems[] = 'PHP darf einige Programmdateien auf dem Server nicht ersetzen.';
        }
        $free = @disk_free_space($this->folder());
        if ($free !== false && $free < 3 * filesize($this->file()) + 50 * 1024 * 1024) {
            $problems[] = 'Auf dem Server ist zu wenig Speicherplatz frei.';
        }

        return [
            'version' => $manifest['version'],
            'built' => $manifest['built'],
            'install' => $install,
            'added' => $added,
            'remove' => $remove,
            'modified' => $modified,
            'migrations' => count(array_diff($migrations, $ran)),
            'problems' => $problems,
            'unwritable' => $unwritable,
        ];
    }

    /**
     * Prüft und entpackt alles, sichert die Daten und sperrt dann die Seite. Programmdateien bleiben noch unverändert.
     *
     * @return string Kennwort, mit dem der Browser das Update fortsetzen darf
     */
    public function start(): string
    {
        // Keine Sperre in der Datenbank: Die käme beim Zurücknehmen mit zurück und verhinderte einen neuen Versuch
        $lock = @fopen($this->file(), 'r') ?: throw new RuntimeException('Lade zuerst ein Paket hoch.');
        if (! flock($lock, LOCK_EX | LOCK_NB)) {
            throw new RuntimeException('Es läuft schon ein Update.');
        }

        try {
            @set_time_limit(300);
            ignore_user_abort(true);
            $plan = $this->plan();
            if ($plan['problems'] !== []) {
                throw new RuntimeException(implode(' ', $plan['problems']));
            }

            File::deleteDirectory($this->work());
            File::ensureDirectoryExists($this->work());
            File::delete("{$this->folder()}/rolled-back.txt");
            $this->extract($plan['install']);
            if ($this->backups->includesDatabase()) {
                $this->backups->create(automatic: true);
            }

            $token = Str::random(48);
            $database = $this->backups->includesDatabase() ? (string) realpath(DB::getDatabaseName()) : null;
            FileSwap::begin($this->work(), [
                'base' => $this->base,
                'hook' => storage_path('framework/maintenance.php'),
                'token' => hash('sha256', $token),
                'finish' => self::FINISH_PATH,
                'install' => $plan['install'],
                'remove' => $plan['remove'],
                'added' => $plan['added'],
                'database' => $database,
            ]);
            if ($database !== null) {
                try {
                    // Erst jetzt, weil ab hier niemand mehr etwas speichern kann
                    $this->backups->copyDatabase("{$this->work()}/database.sqlite");
                } catch (Throwable $exception) {
                    (new FileSwap($this->work()))->finish();
                    throw $exception;
                }
            }

            return $token;
        } finally {
            fclose($lock);
        }
    }

    /** Läuft schon mit den neuen Programmdateien. */
    public function finish(): void
    {
        if (! is_file("{$this->work()}/state.json")) {
            // Kam die Antwort nicht an, fragt der Browser nach dem Abschluss noch einmal
            if (! is_file("{$this->folder()}/installiert.json") || $this->rolledBack() !== null) {
                throw new RuntimeException($this->rolledBack() ?? 'Es läuft kein Update.');
            }

            return;
        }
        @set_time_limit(300);
        ignore_user_abort(true);
        // Die Sicherung gibt es schon
        $this->databaseUpdate->run(backUp: false);
        File::move("{$this->work()}/".self::MANIFEST, "{$this->folder()}/installiert.json");
        (new FileSwap($this->work()))->finish();
        $this->discard();
        File::deleteDirectory($this->work());
    }

    /** Meldung über ein zurückgenommenes Update, falls es seitdem keinen neuen Versuch gab. */
    public function rolledBack(): ?string
    {
        $file = "{$this->folder()}/rolled-back.txt";

        return is_file($file) ? File::get($file) : null;
    }

    /** @param list<string> $paths */
    private function extract(array $paths): void
    {
        $files = $this->manifest()['files'];
        foreach ($paths as $path) {
            $content = @file_get_contents("phar://{$this->file()}/{$path}");
            if ($content === false || hash('sha256', $content) !== $files[$path]) {
                throw new RuntimeException("Das Paket ist beschädigt ({$path}). Lade es bitte noch einmal hoch.");
            }
            $target = "{$this->work()}/new/{$path}";
            File::ensureDirectoryExists(dirname($target));
            if (@file_put_contents($target, $content) !== strlen($content)) {
                throw new RuntimeException('Das Paket ließ sich nicht entpacken. Ist noch genug Platz auf dem Server?');
            }
        }
        File::put("{$this->work()}/".self::MANIFEST, (string) file_get_contents("phar://{$this->file()}/".self::MANIFEST));
    }

    /** @return array{version: string, built: string, php: string, files: array<string, string>} */
    private function manifest(): array
    {
        $message = 'Das ist kein Update-Paket für diese App.';
        try {
            new PharData($this->file(), FilesystemIterator::SKIP_DOTS);
            $manifest = json_decode((string) file_get_contents("phar://{$this->file()}/".self::MANIFEST), true, flags: JSON_THROW_ON_ERROR);
        } catch (Throwable) {
            throw new RuntimeException($message);
        }
        $valid = is_array($manifest) && ($manifest['app'] ?? null) === self::APP
            && is_string($manifest['version'] ?? null) && preg_match('/^\d+\.\d+\.\d+$/', $manifest['version'])
            && is_string($manifest['php'] ?? null) && is_string($manifest['built'] ?? null)
            && is_array($manifest['files'] ?? null) && isset($manifest['files']['public/index.php'], $manifest['files']['vendor/autoload.php']);
        if (! $valid) {
            throw new RuntimeException($message);
        }
        foreach ($manifest['files'] as $path => $hash) {
            if (! is_string($hash) || ! self::isAllowedPath((string) $path)) {
                throw new RuntimeException("Das Paket enthält einen unerlaubten Pfad: {$path}");
            }
        }

        return $manifest;
    }

    /** @return array<string, string> Prüfsummen der Dateien, die das letzte Paket gebracht hat */
    private function installed(): array
    {
        $file = "{$this->folder()}/installiert.json";

        return is_file($file) ? (json_decode(File::get($file), true)['files'] ?? []) : [];
    }

    /**
     * Zum Ersetzen einer Datei muss PHP in ihren Ordner schreiben dürfen.
     *
     * @param  list<string>  $paths
     * @return list<string>
     */
    private function unwritable(array $paths): array
    {
        $folders = [];
        foreach (array_unique(array_map(dirname(...), $paths)) as $folder) {
            while ($folder !== '.' && ! is_dir("{$this->base}/{$folder}")) {
                $folder = dirname($folder);
            }
            $folders[$folder] = is_writable("{$this->base}/{$folder}");
        }

        return array_keys($folders, false, true);
    }

    private function folder(): string
    {
        return storage_path('app/updates');
    }

    private function file(): string
    {
        return "{$this->folder()}/paket.zip";
    }

    private function work(): string
    {
        return "{$this->folder()}/work";
    }
}
