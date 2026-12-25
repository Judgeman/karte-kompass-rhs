<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/** Gibt den beiden Maßstab-Beispielen eine Karte mit Lineal. Selbst geänderte Aufgaben bleiben, wie sie sind. */
return new class extends Migration
{
    public function up(): void
    {
        $this->convert(
            'Luftlinie zum Alheimer',
            'Auf einer Karte im Maßstab 1:50.000 misst du vom Rotenburger Schloss bis zum Gipfel des Alheimers 9,2 cm. Wie weit ist das in der Natur?',
            [
                'description' => 'Miss auf der Karte im Maßstab 1:50.000 die Luftlinie vom Rotenburger Schloss (A) bis zum Gipfel des Alheimers (B). Wie weit ist das in der Natur?',
                'explanation' => 'Das Lineal zeigt 9,2 cm. 1 cm auf der Karte sind 50.000 cm, also 500 m. 9,2 × 500 m = 4.600 m.',
                'config' => [
                    'value' => 4600, 'tolerance' => 100, 'unit' => 'm', 'show_map' => true, 'grid' => 'utmref', 'scale' => 50000,
                    'from_lat' => 50.99518, 'from_lng' => 9.72887, 'to_lat' => 51.03653, 'to_lng' => 9.73183,
                ],
            ],
        );
        $this->convert(
            'Von Lispenhausen nach Bebra',
            'Auf einer Karte im Maßstab 1:25.000 misst du vom Bahnhof Lispenhausen bis zum Bahnhof Bebra 12,8 cm. Wie weit ist das in der Natur?',
            [
                'description' => 'Miss auf der Karte im Maßstab 1:25.000 die Luftlinie vom Bahnhof Lispenhausen (A) bis zum Bahnhof Bebra (B). Wie weit ist das in der Natur?',
                'explanation' => 'Das Lineal zeigt 12,8 cm. 1 cm auf der Karte sind 25.000 cm, also 250 m. 12,8 × 250 m = 3.200 m.',
                'config' => [
                    'value' => 3200, 'tolerance' => 75, 'unit' => 'm', 'show_map' => true, 'grid' => 'utmref', 'scale' => 25000,
                    'from_lat' => 50.99002, 'from_lng' => 9.76709, 'to_lat' => 50.96899, 'to_lng' => 9.7982,
                ],
            ],
        );
    }

    /** @param  array{description: string, explanation: string, config: array<string, mixed>}  $new */
    private function convert(string $title, string $oldDescription, array $new): void
    {
        DB::table('tasks')
            ->where('title', $title)->where('description', $oldDescription)->where('type', 'number')
            ->update(['config' => json_encode($new['config'])] + $new);
    }
};
