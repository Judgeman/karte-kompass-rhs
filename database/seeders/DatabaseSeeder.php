<?php

namespace Database\Seeders;

use App\Enums\TaskType;
use App\Models\Category;
use Illuminate\Database\Seeder;

/** Legt Beispielkategorien und je eine Aufgabe pro Aufgabentyp an, aber keine Benutzer. */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // Mehrfaches Ausführen soll bestehende Inhalte nicht doppelt anlegen
        if (Category::exists()) {
            $this->command?->warn('Es gibt schon Kategorien, Beispielinhalte werden nicht angelegt.');

            return;
        }

        $herkules = ['lat' => 51.31619, 'lng' => 9.39339];

        Category::create([
            'name' => 'Koordinaten',
            'description' => 'Koordinaten lesen, eingeben und auf der Karte wiederfinden.',
            'position' => 1,
        ])->tasks()->createMany([
            [
                'title' => 'Wo steht der Herkules?',
                'description' => 'Der markierte Punkt ist der Herkules über Kassel. Lies seine UTMREF-Koordinate am Gitter ab.',
                'explanation' => 'Erst rechts, dann hoch: Lies die Linie links vom Punkt ab und schätze die Zehntel bis zum Punkt. Dann dasselbe mit der Linie unter dem Punkt.',
                'type' => TaskType::Coordinates,
                'config' => [...$herkules, 'tolerance' => 150, 'grid' => 'utmref', 'view_lat' => 51.318, 'view_lng' => 9.4, 'view_zoom' => 13],
                'points' => 20, 'penalty' => 5, 'position' => 1, 'is_published' => true,
            ],
            [
                'title' => 'Finde das Brandenburger Tor',
                'description' => 'Setze einen Punkt bei 33U UU 8991 1969.',
                'explanation' => '89 und 19 sind die Gitterlinien links und unter dem Punkt. Die übrigen Ziffern 91 und 69 sagen, wie weit es in Hundertsteln eines Kilometers nach rechts und nach oben geht.',
                'type' => TaskType::MapPoint,
                'config' => ['lat' => 52.51628, 'lng' => 13.37770, 'tolerance' => 200, 'grid' => 'utmref', 'view_lat' => 52.52, 'view_lng' => 13.4, 'view_zoom' => 12],
                'points' => 20, 'penalty' => 5, 'position' => 2, 'is_published' => true,
            ],
        ]);

        Category::create([
            'name' => 'Karte',
            'description' => 'Maßstab, Entfernungen und Kartenzeichen.',
            'position' => 2,
        ])->tasks()->createMany([
            [
                'title' => 'Entfernung aus dem Maßstab',
                'description' => 'Auf einer Karte im Maßstab 1:25.000 misst du 6 cm zwischen zwei Punkten. Wie weit ist das in der Natur?',
                'explanation' => '1 cm auf der Karte sind 25.000 cm, also 250 m. 6 × 250 m = 1.500 m.',
                'type' => TaskType::Number,
                'config' => ['value' => 1500, 'tolerance' => 0, 'unit' => 'm'],
                'points' => 10, 'penalty' => 3, 'position' => 1, 'is_published' => true,
            ],
            [
                'title' => 'Enge Höhenlinien',
                'description' => 'Auf der Karte liegen die Höhenlinien an einer Stelle sehr dicht beieinander. Was bedeutet das?',
                'explanation' => 'Jede Linie steht für dieselbe Höhe. Je dichter sie liegen, desto mehr Höhe überwindest du auf kurzer Strecke.',
                'type' => TaskType::Choice,
                'config' => ['options' => ['Das Gelände ist flach.', 'Das Gelände ist steil.', 'Dort verläuft ein Bach.'], 'correct' => 1],
                'points' => 5, 'penalty' => 3, 'position' => 2, 'is_published' => true,
            ],
        ]);

        Category::create([
            'name' => 'Kompass',
            'description' => 'Himmelsrichtungen und Marschrichtungszahlen.',
            'position' => 3,
        ])->tasks()->create([
            'title' => 'Vom Schloss zum Herkules',
            'description' => 'Du stehst am Schloss Wilhelmshöhe und willst zum Herkules. Welche Marschrichtungszahl stellst du ein?',
            'explanation' => 'Der Kompass wird am Standort angelegt, der Pfeil zeigt zum Ziel. Die Zahl liest du am Ring im Uhrzeigersinn ab Nord ab.',
            'type' => TaskType::Bearing,
            'config' => ['from_lat' => 51.31505, 'from_lng' => 9.41610, 'to_lat' => $herkules['lat'], 'to_lng' => $herkules['lng'], 'tolerance' => 5, 'grid' => 'utmref'],
            'points' => 15, 'penalty' => 4, 'position' => 1, 'is_published' => true,
        ]);
    }
}
