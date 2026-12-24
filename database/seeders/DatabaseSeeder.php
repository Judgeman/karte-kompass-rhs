<?php

namespace Database\Seeders;

use App\Enums\TaskType;
use App\Models\Category;
use Illuminate\Database\Seeder;

/**
 * Beispielaufgaben rund um Rotenburg an der Fulda, keine Benutzer.
 * Die Positionen sind aus OpenStreetMap abgelesen.
 */
class DatabaseSeeder extends Seeder
{
    private const SCHLOSS = [50.99518, 9.72887];

    private const FULDABRUECKE = [50.99640, 9.72829];

    private const BAHNHOF_ROTENBURG = [50.99786, 9.73329];

    private const BAHNHOF_BEBRA = [50.96899, 9.79820];

    private const ALHEIMER = [51.03653, 9.73183];

    public function run(): void
    {
        $this->category('Koordinaten', 'UTMREF-Koordinaten ablesen und auf der Karte wiederfinden.', 1, [
            [
                'title' => 'Wo liegt das Rotenburger Schloss?',
                'description' => 'Der markierte Punkt ist das Landgräfliche Schloss. Lies seine UTMREF-Koordinate am Gitter ab, mit je 4 Ziffern.',
                'explanation' => 'Erst rechts, dann hoch: Lies die Linie links vom Punkt ab und schätze die Zehntel bis zum Punkt. Dann dasselbe mit der Linie unter dem Punkt. Das Schloss liegt bei 32U NB 5114 4954.',
                'type' => TaskType::Coordinates,
                'config' => $this->point(self::SCHLOSS, 40, [50.9962, 9.7310, 16]),
                'points' => 20, 'penalty' => 5,
            ],
            [
                'title' => 'Treffpunkt an der Fulda',
                'description' => 'Als Treffpunkt wird dir 32U NB 5110 4967 durchgegeben. Setze den Punkt auf der Karte.',
                'explanation' => 'Der Treffpunkt ist die Alte Fuldabrücke. 511 und 496 sind die Gitterlinien links und unter dem Punkt, die letzte Ziffer steht jeweils für weitere 10-Meter-Schritte.',
                'type' => TaskType::MapPoint,
                'config' => $this->point(self::FULDABRUECKE, 50, [50.9950, 9.7265, 16]),
                'points' => 20, 'penalty' => 5,
            ],
            [
                'title' => 'Gipfel des Alheimers',
                'description' => 'Der markierte Punkt ist der Gipfel des Alheimers nördlich von Rotenburg. Lies seine UTMREF-Koordinate ab, mit je 3 Ziffern.',
                'explanation' => 'Mit je 3 Ziffern gibst du ein Quadrat von 100 Metern an: 32U NB 513 541.',
                'type' => TaskType::Coordinates,
                'config' => $this->point(self::ALHEIMER, 100, [51.0330, 9.7250, 14]),
                'points' => 15, 'penalty' => 4,
            ],
            [
                'title' => 'Welcher Ort ist gemeint?',
                'description' => 'Jemand gibt dir die Koordinate 32U NB 560 466 durch. Setze den Punkt auf der Karte.',
                'explanation' => 'Die Koordinate führt zum Bahnhof Bebra.',
                'type' => TaskType::MapPoint,
                'config' => $this->point(self::BAHNHOF_BEBRA, 200, [50.9800, 9.7700, 13]),
                'points' => 15, 'penalty' => 4,
            ],
        ]);

        $this->category('Karte', 'Maßstab, Entfernungen, Höhen und Kartenzeichen.', 2, [
            [
                'title' => 'Luftlinie zum Alheimer',
                'description' => 'Auf einer Karte im Maßstab 1:50.000 misst du vom Rotenburger Schloss bis zum Gipfel des Alheimers 9,2 cm. Wie weit ist das in der Natur?',
                'explanation' => '1 cm auf der Karte sind 50.000 cm, also 500 m. 9,2 × 500 m = 4.600 m.',
                'type' => TaskType::Number,
                'config' => ['value' => 4600, 'tolerance' => 0, 'unit' => 'm'],
                'points' => 10, 'penalty' => 3,
            ],
            [
                'title' => 'Höhenunterschied',
                'description' => 'Der Emanuelsberg am Stadtrand ist 256 m hoch, der Alheimer 549 m. Wie viele Höhenmeter liegen zwischen den beiden Gipfeln?',
                'explanation' => '549 m − 256 m = 293 m. Unterwegs kommen mehr zusammen, weil du dazwischen ins Fuldatal hinabsteigst.',
                'type' => TaskType::Number,
                'config' => ['value' => 293, 'tolerance' => 0, 'unit' => 'm'],
                'points' => 5, 'penalty' => 2,
            ],
            [
                'title' => 'Enge Höhenlinien',
                'description' => 'Auf der Karte liegen die Höhenlinien an einer Stelle sehr dicht beieinander. Was bedeutet das?',
                'explanation' => 'Jede Linie steht für dieselbe Höhe. Je dichter sie liegen, desto mehr Höhe überwindest du auf kurzer Strecke.',
                'type' => TaskType::Choice,
                'config' => ['options' => ['Das Gelände ist flach.', 'Das Gelände ist steil.', 'Dort verläuft ein Bach.'], 'correct' => 1],
                'points' => 5, 'penalty' => 3,
            ],
        ]);

        $this->category('Kompass', 'Himmelsrichtungen und Marschrichtungszahlen.', 3, [
            [
                'title' => 'Vom Schloss zum Alheimer',
                'description' => 'Du stehst am Rotenburger Schloss und willst zum Alheimer. Welche Marschrichtungszahl stellst du ein?',
                'explanation' => 'Der Alheimer liegt fast genau im Norden, die Peilung beträgt rund 3°.',
                'type' => TaskType::Bearing,
                'config' => $this->bearing(self::SCHLOSS, self::ALHEIMER),
                'points' => 15, 'penalty' => 4,
            ],
            [
                'title' => 'Von Rotenburg nach Bebra',
                'description' => 'Du stehst am Bahnhof Rotenburg. In welcher Richtung liegt der Bahnhof Bebra?',
                'explanation' => 'Bebra liegt im Südosten, die Peilung beträgt rund 125°.',
                'type' => TaskType::Bearing,
                'config' => $this->bearing(self::BAHNHOF_ROTENBURG, self::BAHNHOF_BEBRA),
                'points' => 15, 'penalty' => 4,
            ],
            [
                'title' => 'Der Weg zurück',
                'description' => 'Vom Schloss aus bist du mit der Marschrichtungszahl 276 zum Emanuelsberg gegangen. Welche Zahl stellst du für den Rückweg ein?',
                'explanation' => 'Die Gegenrichtung liegt genau 180° entfernt: 276° − 180° = 96°. Bei Zahlen unter 180° rechnest du plus 180°.',
                'type' => TaskType::Number,
                'config' => ['value' => 96, 'tolerance' => 0, 'unit' => 'Grad'],
                'points' => 10, 'penalty' => 3,
            ],
        ]);
    }

    /**
     * Legt nur an, was noch fehlt. Bestehende Kategorien und Aufgaben bleiben unverändert.
     *
     * @param  list<array<string, mixed>>  $tasks
     */
    private function category(string $name, string $description, int $position, array $tasks): void
    {
        $category = Category::firstOrCreate(['name' => $name], compact('description', 'position'));

        foreach ($tasks as $index => $task) {
            $category->tasks()->firstOrCreate(
                ['title' => $task['title']],
                [...$task, 'position' => $index + 1, 'is_published' => true],
            );
        }
    }

    /**
     * @param  array{0: float, 1: float}  $position
     * @param  array{0: float, 1: float, 2: int}  $view  Mitte und Zoomstufe des Startausschnitts
     * @return array<string, mixed>
     */
    private function point(array $position, int $tolerance, array $view): array
    {
        return [
            'grid' => 'utmref',
            'lat' => $position[0], 'lng' => $position[1], 'tolerance' => $tolerance,
            'view_lat' => $view[0], 'view_lng' => $view[1], 'view_zoom' => $view[2],
        ];
    }

    /**
     * @param  array{0: float, 1: float}  $from
     * @param  array{0: float, 1: float}  $to
     * @return array<string, mixed>
     */
    private function bearing(array $from, array $to): array
    {
        return [
            'grid' => 'utmref',
            'from_lat' => $from[0], 'from_lng' => $from[1],
            'to_lat' => $to[0], 'to_lng' => $to[1],
            'tolerance' => 5,
        ];
    }
}
