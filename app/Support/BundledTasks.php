<?php

namespace App\Support;

use App\Models\Setting;
use App\Models\Task;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Aufgaben, die mit der App im Ordner aufgaben/ kommen.
 *
 * Jede wird nur einmal angeboten. Was es schon einmal gab oder was der Admin ausgeblendet hat, merkt sich die App,
 * damit gelöschte und umbenannte Aufgaben nicht wieder als neu gelten.
 */
final class BundledTasks
{
    private const KEY = 'known-tasks';

    public function __construct(private readonly TaskImporter $importer, private ?string $folder = null)
    {
        $this->folder ??= base_path('aufgaben');
    }

    /** @return Collection<int, array{title: string, location: ?string, draft: bool}> */
    public function available(): Collection
    {
        $bundled = $this->bundled();
        $known = $this->known();
        $existing = Task::whereIn('title', $bundled->pluck('title'))->pluck('title');
        if ($existing->diff($known)->isNotEmpty()) {
            $this->remember($known = $known->merge($existing));
        }

        return $bundled->whereNotIn('title', $known)->values();
    }

    /** @return int Anzahl der angelegten Aufgaben */
    public function import(): int
    {
        return DB::transaction(function () {
            $titles = $this->available()->pluck('title')->all();
            $created = 0;
            foreach ($this->files() as $file) {
                $created += $this->importer->import($file, $titles)['created'];
            }
            $this->dismiss();

            return $created;
        });
    }

    public function dismiss(): void
    {
        $this->remember($this->known()->merge($this->bundled()->pluck('title')));
    }

    /** @return Collection<int, array{title: string, location: ?string, draft: bool}> */
    private function bundled(): Collection
    {
        return collect($this->files())->flatMap(function (string $file) {
            $data = json_decode((string) file_get_contents($file), true);

            return collect(is_array($data) && array_is_list($data) ? $data : [$data])->flatMap(fn ($entry) => $entry['tasks'] ?? []);
        })->filter(fn ($task) => is_string($task['title'] ?? null))->map(fn (array $task) => [
            'title' => $task['title'],
            'location' => $task['location'] ?? null,
            'draft' => ! ($task['is_published'] ?? false),
        ])->values();
    }

    /** @return list<string> */
    private function files(): array
    {
        return glob("{$this->folder}/*.json") ?: [];
    }

    /** @return Collection<int, string> */
    private function known(): Collection
    {
        // Nach einem Wechsel von APP_KEY ist der Eintrag nicht mehr lesbar
        return collect(rescue(fn () => Setting::find(self::KEY)?->value, [], false));
    }

    /** @param Collection<int, string> $titles */
    private function remember(Collection $titles): void
    {
        Setting::whereKey(self::KEY)->delete();
        Setting::create(['key' => self::KEY, 'value' => $titles->unique()->values()->all()]);
    }
}
