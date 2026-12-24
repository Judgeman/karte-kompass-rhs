<?php

namespace App\Support;

use App\Enums\TaskType;
use App\Models\Task;
use Illuminate\Validation\ValidationException;

final class AnswerChecker
{
    /** Übliche Schwankung eines Smartphones im Freien, in Metern */
    private const GPS_NOISE_M = 25;

    /** @return array<string, mixed> Validierungsregeln für das Antwortformular */
    public static function rules(Task $task): array
    {
        return match ($task->type) {
            TaskType::Choice => ['option' => ['required', 'integer', 'min:0']],
            TaskType::Number => ['value' => ['required', 'numeric']],
            TaskType::Coordinates => $task->grid() === 'utmref' ? ['utmref' => ['required', 'string', 'max:50']] : [
                'lat' => ['required', 'string', 'max:50'],
                'lng' => ['required', 'string', 'max:50'],
            ],
            TaskType::MapPoint => [
                'lat' => ['required', 'numeric', 'between:-90,90'],
                'lng' => ['required', 'numeric', 'between:-180,180'],
            ],
            TaskType::Bearing => ['value' => ['required', 'numeric', 'between:0,360']],
            TaskType::Field => [
                'lat' => ['required', 'numeric', 'between:-90,90'],
                'lng' => ['required', 'numeric', 'between:-180,180'],
                'accuracy' => ['required', 'numeric', 'min:0'],
            ],
        };
    }

    /** @param array<string, mixed> $answer bereits nach rules() geprüfte Eingaben */
    public static function check(Task $task, array $answer): CheckResult
    {
        $config = $task->config;

        return match ($task->type) {
            TaskType::Choice => new CheckResult((int) $answer['option'] === (int) $config['correct']),
            TaskType::Number => new CheckResult(
                // Der winzige Zuschlag gleicht Rundungsfehler an der Toleranzgrenze aus
                abs((float) $answer['value'] - (float) $config['value']) <= (float) $config['tolerance'] + 1e-9
            ),
            TaskType::Coordinates => $task->grid() === 'utmref'
                ? self::checkUtmref($config, $answer['utmref'])
                : self::checkCoordinates($config, $answer),
            TaskType::MapPoint => self::checkPosition($config, (float) $answer['lat'], (float) $answer['lng']),
            TaskType::Bearing => self::checkBearing($config, (float) $answer['value']),
            TaskType::Field => self::checkField($config, $answer),
        };
    }

    /**
     * Was vom Versuch gespeichert wird. Bei Geländeaufgaben nur der Abstand zum Ziel,
     * damit keine Standorte der Benutzer in der Datenbank landen.
     *
     * @param  array<string, mixed>  $answer
     * @return array<string, mixed>
     */
    public static function storable(Task $task, array $answer): array
    {
        return $task->type === TaskType::Field
            ? ['distance' => (int) round(self::fieldDistance($task->config, $answer))]
            : $answer;
    }

    /**
     * Ob zwei gespeicherte Versuche dieselbe Antwort sind. GPS-Werte schwanken,
     * deshalb gilt bei Geländeaufgaben fast derselbe Abstand als derselbe Ort.
     *
     * @param  array<string, mixed>  $a
     * @param  array<string, mixed>  $b
     */
    public static function isSameAnswer(Task $task, array $a, array $b): bool
    {
        return $task->type === TaskType::Field
            ? abs($a['distance'] - $b['distance']) <= self::GPS_NOISE_M
            : $a == $b;
    }

    private static function fieldDistance(array $config, array $answer): float
    {
        return Geo::distance($config['lat'], $config['lng'], (float) $answer['lat'], (float) $answer['lng']);
    }

    private static function checkField(array $config, array $answer): CheckResult
    {
        if ((float) $answer['accuracy'] > max($config['tolerance'], self::GPS_NOISE_M)) {
            throw ValidationException::withMessages([
                'accuracy' => 'Dein GPS ist gerade zu ungenau (± '.round((float) $answer['accuracy']).' m). '
                    .'Geh möglichst unter freien Himmel, warte kurz und versuch es noch einmal. Das kostet keine Punkte.',
            ]);
        }

        $distance = self::fieldDistance($config, $answer);

        return $distance <= $config['tolerance']
            ? new CheckResult(true)
            : new CheckResult(false, 'Bis zum Ziel sind es noch etwa '.self::readableDistance($distance).'.');
    }

    private static function readableDistance(float $distance): string
    {
        return $distance >= 1000
            ? number_format($distance / 1000, 1, ',', '.').' km'
            : round($distance).' m';
    }

    private static function checkCoordinates(array $config, array $answer): CheckResult
    {
        $lat = CoordinateParser::latitude($answer['lat']);
        $lng = CoordinateParser::longitude($answer['lng']);

        $errors = [];
        if ($lat === null) {
            $errors['lat'] = "Diese Breite kann ich nicht lesen. Beispiel: N 51° 18,765'";
        }
        if ($lng === null) {
            $errors['lng'] = "Diese Länge kann ich nicht lesen. Beispiel: E 9° 28,782'";
        }
        if ($errors) {
            throw ValidationException::withMessages($errors);
        }

        return self::checkPosition($config, $lat, $lng);
    }

    private static function checkUtmref(array $config, string $value): CheckResult
    {
        $point = Utmref::parse($value, Utmref::gridZone($config['lat'], $config['lng']));

        if ($point === null) {
            throw ValidationException::withMessages([
                'utmref' => 'Diese UTMREF-Koordinate kann ich nicht lesen. Beispiel: 32U ME 1234 5678',
            ]);
        }

        // Sonst träfe man mit einem großen Quadrat und wenigen Ziffern fast immer
        if ($point['size'] > 2 * $config['tolerance']) {
            $digits = (int) max(1, ceil(5 - log10(2 * $config['tolerance'])));

            throw ValidationException::withMessages([
                'utmref' => "Das ist zu ungenau. Gib je {$digits} Ziffern für Ost- und Nordwert an.",
            ]);
        }

        // Richtig ist immer das Quadrat, in dem der Punkt liegt, auch wenn dessen Mitte weiter weg ist
        [$easting, $northing] = Utmref::toUtm($config['lat'], $config['lng'], $point['zone']);
        if (floor($easting / $point['size']) === floor($point['easting'] / $point['size'])
            && floor($northing / $point['size']) === floor($point['northing'] / $point['size'])) {
            return new CheckResult(true);
        }

        return self::checkPosition($config, $point['lat'], $point['lng']);
    }

    private static function checkPosition(array $config, float $lat, float $lng): CheckResult
    {
        $distance = Geo::distance($config['lat'], $config['lng'], $lat, $lng);

        if ($distance <= $config['tolerance']) {
            return new CheckResult(true);
        }

        return new CheckResult(false, 'Du liegst etwa '.self::readableDistance($distance).' daneben.');
    }

    private static function checkBearing(array $config, float $value): CheckResult
    {
        $target = Geo::bearing($config['from_lat'], $config['from_lng'], $config['to_lat'], $config['to_lng']);
        $tolerance = (float) $config['tolerance'];

        if (Geo::angleDifference($target, $value) <= $tolerance) {
            return new CheckResult(true);
        }

        if (Geo::angleDifference($target + 180, $value) <= $tolerance) {
            return new CheckResult(false, 'Das ist genau die Gegenrichtung. Peile vom Standort zum Ziel, nicht umgekehrt.');
        }

        return new CheckResult(false);
    }
}
