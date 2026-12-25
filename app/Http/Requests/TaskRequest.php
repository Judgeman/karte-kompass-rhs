<?php

namespace App\Http\Requests;

use App\Enums\TaskType;
use App\Support\Geo;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/** Der Zugriff ist über die Admin-Middleware der Route geschützt. */
class TaskRequest extends FormRequest
{
    /** Übliche Maßstäbe topografischer Karten */
    public const MAP_SCALES = [10000, 25000, 50000, 100000];

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'category_id' => ['required', 'integer', 'exists:categories,id'],
            'title' => ['required', 'string', 'max:255'],
            'location' => ['nullable', 'string', 'max:100'],
            'description' => ['required', 'string', 'max:10000'],
            'explanation' => ['nullable', 'string', 'max:10000'],
            'type' => ['required', Rule::enum(TaskType::class)],
            'points' => ['required', 'integer', 'min:1', 'max:1000'],
            'penalty' => ['required', 'integer', 'min:0', 'lte:points'],
            'position' => ['required', 'integer', 'min:0', 'max:10000'],
            'config' => ['required', 'array'],
            ...$this->configRules(),
        ];
    }

    /** @return array<string, mixed> */
    private function configRules(): array
    {
        $lat = ['required', 'numeric', 'between:-85,85'];
        $lng = ['required', 'numeric', 'between:-180,180'];
        $grid = ['required', Rule::in(['utmref', 'geo'])];

        return match (TaskType::tryFrom($this->string('type')->toString())) {
            TaskType::Choice => [
                'config.options' => ['required', 'array', 'max:6'],
                'config.options.*' => ['nullable', 'string', 'max:500'],
                'config.correct' => ['required', 'integer', 'between:0,5'],
            ],
            TaskType::Number => [
                'config.value' => ['required', 'numeric'],
                'config.tolerance' => ['required', 'numeric', 'min:0'],
                'config.unit' => ['nullable', 'string', 'max:20'],
                ...($this->boolean('config.show_map') ? [
                    'config.grid' => $grid,
                    'config.scale' => ['required', 'integer', Rule::in(self::MAP_SCALES)],
                    'config.from_lat' => $lat,
                    'config.from_lng' => $lng,
                    'config.to_lat' => $lat,
                    'config.to_lng' => $lng,
                ] : []),
            ],
            TaskType::Coordinates, TaskType::MapPoint => [
                'config.grid' => $grid,
                'config.lat' => $lat,
                'config.lng' => $lng,
                'config.tolerance' => ['required', 'numeric', 'min:1', 'max:1000000'],
                'config.view_lat' => $lat,
                'config.view_lng' => ['required', 'numeric'],
                'config.view_zoom' => ['required', 'integer', 'between:1,20'],
            ],
            TaskType::Bearing => [
                'config.grid' => $grid,
                'config.from_lat' => $lat,
                'config.from_lng' => $lng,
                'config.to_lat' => $lat,
                'config.to_lng' => $lng,
                'config.tolerance' => ['required', 'numeric', 'between:1,45'],
            ],
            TaskType::Field => [
                'config.grid' => $grid,
                'config.mode' => ['required', Rule::in(['coordinate', 'bearing'])],
                'config.lat' => $lat,
                'config.lng' => $lng,
                'config.tolerance' => ['required', 'numeric', 'min:10', 'max:1000'],
                'config.view_lat' => $lat,
                'config.view_lng' => ['required', 'numeric'],
                'config.view_zoom' => ['required', 'integer', 'between:1,20'],
                ...($this->input('config.mode') === 'bearing' ? [
                    'config.from_lat' => $lat,
                    'config.from_lng' => $lng,
                    'config.declination' => ['required', 'numeric', 'between:-30,30'],
                    'hint_cost' => ['required', 'integer', 'min:0', 'lte:points'],
                ] : []),
            ],
            null => [],
        };
    }

    /** @return array<int, callable> */
    public function after(): array
    {
        return [function (Validator $validator) {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            $config = $this->input('config');

            if ($this->input('type') === TaskType::Choice->value) {
                $options = array_filter($config['options'], fn ($option) => filled($option));

                if (count($options) < 2) {
                    $validator->errors()->add('config.options', 'Gib mindestens zwei Antworten an.');
                } elseif (! isset($options[$config['correct']])) {
                    $validator->errors()->add('config.correct', 'Die als richtig markierte Antwort ist leer.');
                }
            }

            if ($this->input('type') === TaskType::Field->value && $config['mode'] === 'bearing'
                && Geo::distance($config['from_lat'], $config['from_lng'], $config['lat'], $config['lng']) <= 2 * $config['tolerance']) {
                $validator->errors()->add('config.lat', 'Das Ziel liegt zu nah am Ausgangspunkt. Es muss mehr als doppelt so weit weg sein wie die erlaubte Abweichung.');
            }

            if (($this->input('type') === TaskType::Bearing->value
                || ($this->input('type') === TaskType::Number->value && $this->boolean('config.show_map')))
                && (float) $config['from_lat'] === (float) $config['to_lat']
                && (float) $config['from_lng'] === (float) $config['to_lng']) {
                $validator->errors()->add('config.to_lat', 'Standort und Ziel müssen verschieden sein.');
            }
        }];
    }

    /** @return array<string, mixed> Daten im Format der Tabelle tasks */
    public function taskData(): array
    {
        $data = $this->validated();
        $data['location'] = trim($data['location'] ?? '') ?: null;
        $data['hint_cost'] ??= 0;
        $data['is_published'] = $this->boolean('is_published');
        $data['config'] = $data['type'] === TaskType::Choice->value
            ? $this->compactOptions($data['config'])
            : array_map(fn ($value) => is_numeric($value) ? $value + 0 : $value, $data['config']);

        // Nur speichern, wenn gewählt: Sonst sähen ältere Aufgaben beim Speichern geändert aus und Fehlversuche verfielen
        if ($data['type'] === TaskType::Number->value && $this->boolean('config.show_map')) {
            $data['config']['show_map'] = true;
        }
        if ($data['type'] === TaskType::Field->value) {
            $data['config']['show_map'] = $this->boolean('config.show_map');
        }

        return $data;
    }

    /** Entfernt leere Antwortfelder und verschiebt den Index der richtigen Antwort passend. */
    private function compactOptions(array $config): array
    {
        $options = [];
        $correct = 0;

        foreach ($config['options'] as $index => $option) {
            if (blank($option)) {
                continue;
            }
            if ($index === (int) $config['correct']) {
                $correct = count($options);
            }
            $options[] = $option;
        }

        return ['options' => $options, 'correct' => $correct];
    }
}
