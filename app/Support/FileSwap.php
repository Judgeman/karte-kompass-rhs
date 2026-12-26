<?php

namespace App\Support;

use Throwable;

/**
 * Tauscht beim Update die Programmdateien aus und macht das bei Bedarf rückgängig.
 *
 * Läuft als Kopie im Arbeitsordner und ohne Laravel: Während des Austauschs passen die Dateien der App
 * nicht zusammen, und nach einem fehlerhaften Update startet sie vielleicht gar nicht mehr.
 * public/index.php ruft storage/framework/maintenance.php auf, bevor es irgendetwas anderes lädt.
 *
 * Diese Klasse darf deshalb nichts aus der App oder aus vendor verwenden.
 */
final class FileSwap
{
    public const COOKIE = 'update_token';

    /** Ohne Fortschritt gilt ein Update danach als abgebrochen, und die alte Version kommt zurück. */
    private const ABANDONED_AFTER = 600;

    /** @var array{base: string, hook: string, token: string, finish: string, install: list<string>, remove: list<string>, added: list<string>, database: ?string} */
    private array $state;

    public function __construct(private readonly string $work)
    {
        $this->state = json_decode((string) file_get_contents("{$work}/state.json"), true, flags: JSON_THROW_ON_ERROR);
    }

    /**
     * Sperrt die Seite für alle außer dem Browser mit dem passenden Cookie.
     *
     * @param  array<string, mixed>  $state
     */
    public static function begin(string $work, array $state): void
    {
        // Eigener Namensraum, damit die Kopie der neuen Version nicht in die Quere kommt
        $copy = str_replace('namespace App\Support;', 'namespace LaufendesUpdate;', (string) file_get_contents(__FILE__));
        file_put_contents("{$work}/FileSwap.php", $copy);
        file_put_contents("{$work}/state.json", json_encode($state, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));
        touch("{$work}/progress");
        file_put_contents("{$state['hook']}.neu", "<?php\n\nrequire_once ".var_export("{$work}/FileSwap.php", true).";\n\n"
            .'\LaufendesUpdate\FileSwap::guard('.var_export($work, true).");\n");
        rename("{$state['hook']}.neu", $state['hook']);
        self::forget($state['hook']);
    }

    /** Steht vor jedem Aufruf der Seite. Kehrt nur zurück, wenn die App danach starten darf. */
    public static function guard(string $work): void
    {
        if (! is_file("{$work}/state.json")) {
            return;
        }
        $swap = new self($work);
        $lock = fopen("{$work}/lock", 'c');
        // Wer hier wartet, wartet auf einen laufenden Austausch
        flock($lock, LOCK_EX);
        clearstatcache();
        if (! is_file("{$work}/state.json")) {
            return;
        }

        $token = $_COOKIE[self::COOKIE] ?? '';
        $allowed = is_string($token) && hash_equals($swap->state['token'], hash('sha256', $token));
        $step = ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' ? ($_POST['update_step'] ?? null) : null;

        if ($allowed && $step === 'replace') {
            self::answer(fn () => $swap->replace());
        }
        if ($allowed && $step === 'rollback') {
            self::answer(fn () => $swap->rollBack('Das Update wurde zurückgenommen, die vorherige Version läuft wieder.'), isset($_POST['page']));
        }
        if ($allowed && str_ends_with((string) parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH), $swap->state['finish'])) {
            // Ab hier kann sich die Datenbank ändern
            touch("{$work}/progress");
            touch("{$work}/database-touched");
            flock($lock, LOCK_UN);

            return;
        }
        if (time() - (int) filemtime("{$work}/progress") > self::ABANDONED_AFTER) {
            try {
                $swap->rollBack('Das Update wurde unterbrochen. Die vorherige Version läuft wieder.');

                return;
            } catch (Throwable $exception) {
                error_log("Update ließ sich nicht zurücknehmen: {$exception->getMessage()}");
            }
        }

        self::page($allowed);
    }

    /** Lässt sich nach einem Abbruch wiederholen. */
    public function replace(): void
    {
        self::prepare();
        foreach ([...$this->state['install'], ...$this->state['remove']] as $path) {
            $target = "{$this->state['base']}/{$path}";
            $old = "{$this->work}/old/{$path}";
            if (is_file($target) && ! is_file($old) && ! in_array($path, $this->state['added'], true)) {
                self::makeDirectory(dirname($old));
                // Erst unter anderem Namen, sonst sähe eine halbe Kopie nach einem Abbruch vollständig aus
                self::must(copy($target, "{$old}.teil") && rename("{$old}.teil", $old), "{$path} ließ sich nicht sichern.");
            }
        }
        foreach ($this->state['install'] as $path) {
            $new = "{$this->work}/new/{$path}";
            if (is_file($new)) {
                $this->place($new, $path);
            }
        }
        foreach ($this->state['remove'] as $path) {
            $target = "{$this->state['base']}/{$path}";
            self::must(! is_file($target) || unlink($target), "{$path} ließ sich nicht löschen.");
        }
        $this->forgetCompiled();
        touch("{$this->work}/progress");
    }

    /** Stellt Dateien und Datenbank wieder her. Lässt sich ebenfalls wiederholen. */
    public function rollBack(string $message): void
    {
        self::prepare();
        foreach ([...$this->state['install'], ...$this->state['remove']] as $path) {
            $target = "{$this->state['base']}/{$path}";
            $old = "{$this->work}/old/{$path}";
            if (is_file($old)) {
                $this->place($old, $path, keep: true);
            } elseif (in_array($path, $this->state['added'], true) && is_file($target)) {
                self::must(unlink($target), "{$path} ließ sich nicht löschen.");
            }
        }
        $snapshot = "{$this->work}/database.sqlite";
        if ($this->state['database'] !== null && is_file("{$this->work}/database-touched") && is_file($snapshot)) {
            self::replaceDatabase($snapshot, $this->state['database']);
        }
        $this->forgetCompiled();
        file_put_contents(dirname($this->work).'/rolled-back.txt', $message);
        $this->finish();
    }

    /** Gibt die Seite wieder frei. */
    public function finish(): void
    {
        if (is_file($this->state['hook'])) {
            unlink($this->state['hook']);
            self::forget($this->state['hook']);
        }
        unlink("{$this->work}/state.json");
    }

    /** Die Datei wird in einem Schritt ersetzt, es gibt nie eine halb geschriebene Datenbank. */
    public static function replaceDatabase(string $source, string $target): void
    {
        self::must(copy($source, "{$target}.neu"), 'Die Datenbank ließ sich nicht schreiben.');
        chmod("{$target}.neu", is_file($target) ? fileperms($target) & 0777 : 0644);
        // Reste der alten Datenbank würden sonst in die neue eingespielt
        foreach (['-wal', '-shm', '-journal'] as $suffix) {
            if (is_file($target.$suffix)) {
                unlink($target.$suffix);
            }
        }
        self::must(rename("{$target}.neu", $target), 'Die Datenbank ließ sich nicht ersetzen.');
    }

    private function place(string $source, string $path, bool $keep = false): void
    {
        $target = "{$this->state['base']}/{$path}";
        self::makeDirectory(dirname($target));
        $permissions = is_file($target) ? fileperms($target) & 0777 : 0644;
        if ($keep) {
            self::must(copy($source, "{$target}.neu"), "{$path} ließ sich nicht schreiben.");
            $source = "{$target}.neu";
        }
        self::must(rename($source, $target), "{$path} ließ sich nicht ersetzen.");
        @chmod($target, $permissions);
    }

    /** Übersetzte Vorlagen und zwischengespeicherte Einstellungen gehören zur anderen Version. */
    private function forgetCompiled(): void
    {
        foreach (['bootstrap/cache', 'storage/framework/views'] as $directory) {
            foreach (glob("{$this->state['base']}/{$directory}/*.php") ?: [] as $file) {
                @unlink($file);
            }
        }
        clearstatcache(true);
        if (function_exists('opcache_reset')) {
            @opcache_reset();
        }
    }

    private static function prepare(): void
    {
        ignore_user_abort(true);
        @set_time_limit(0);
    }

    private static function forget(string $file): void
    {
        if (function_exists('opcache_invalidate')) {
            @opcache_invalidate($file, true);
        }
    }

    private static function makeDirectory(string $directory): void
    {
        self::must(is_dir($directory) || @mkdir($directory, 0755, true) || is_dir($directory), "Der Ordner {$directory} ließ sich nicht anlegen.");
    }

    private static function must(bool $done, string $message): void
    {
        if (! $done) {
            throw new \RuntimeException($message);
        }
    }

    private static function answer(callable $action, bool $redirect = false): never
    {
        try {
            $action();
            $result = ['ok' => true];
        } catch (Throwable $exception) {
            http_response_code(500);
            $result = ['ok' => false, 'message' => $exception->getMessage()];
        }
        header('Cache-Control: no-store');
        if ($redirect && $result['ok']) {
            header('Location: ?', true, 303);
            exit;
        }
        header('Content-Type: application/json');
        echo json_encode($result);
        exit;
    }

    private static function page(bool $allowed): never
    {
        http_response_code(503);
        header('Content-Type: text/html; charset=utf-8');
        header('Cache-Control: no-store');
        header('Retry-After: 30');
        $form = $allowed
            ? '<p>Falls das Update hängen geblieben ist, holst du hier die vorherige Version zurück.</p>'
                .'<form method="post"><input type="hidden" name="page" value="1"><button name="update_step" value="rollback">Vorherige Version wiederherstellen</button></form>'
            : '';
        echo '<!doctype html><html lang="de"><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">'
            .'<title>Gleich wieder da</title><style>body{font:1.1rem/1.6 system-ui,sans-serif;background:#e8f0e6;color:#1d2b24;display:grid;place-items:center;min-height:90vh;margin:0;padding:1rem}'
            .'main{background:#fff;padding:2rem;border-radius:8px;max-width:30rem}h1{margin-top:0}button{font:inherit;font-weight:600;padding:.6rem 1.1rem;border:0;border-radius:6px;background:#1f3b2f;color:#fff;cursor:pointer}</style>'
            ."<main><h1>Gleich wieder da</h1><p>Karte Kompass RHS wird gerade aktualisiert. Lade die Seite in einer Minute neu.</p>{$form}</main></html>";
        exit;
    }
}
