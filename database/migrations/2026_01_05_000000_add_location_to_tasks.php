<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Orte der Beispielaufgaben, damit sie auch in bestehenden Installationen eingetragen sind */
    private const EXAMPLES = [
        'Rotenburg' => [
            'Wo liegt das Rotenburger Schloss?', 'Treffpunkt an der Fulda', 'Gipfel des Alheimers', 'Luftlinie zum Alheimer',
            'Höhenunterschied', 'Vom Schloss zum Alheimer', 'Von Rotenburg nach Bebra', 'Der Weg zurück',
            'Treffpunkt im Schlosspark', 'Vom Brunnen aus',
        ],
        'Lispenhausen' => [
            'Kirche in Lispenhausen', 'Treffpunkt in Lispenhausen', 'Von Lispenhausen nach Bebra', 'Von Lispenhausen nach Rotenburg',
        ],
        'Bebra' => [
            'Wasserturm in Bebra', 'Treffpunkt in Bebra', 'Von Bebra nach Ronshausen', 'Vom Wasserturm zum Kesselsberg', 'In der Mende-Anlage',
        ],
        'Ronshausen' => [
            'Gipfel des Kehlbergs', 'Treffpunkt in Ronshausen', 'Vom Lingelkopf zum Hühnerkopf', 'Vom Bahnhof Ronshausen zum Kehlberg',
        ],
        'Bad Hersfeld' => [
            'Stiftsruine in Bad Hersfeld', 'Aussicht über Bad Hersfeld', 'Von Bad Hersfeld nach Bebra',
            'Vom Bahnhof Bad Hersfeld zum Tageberg', 'Treffpunkt in der Hersfelder Altstadt',
        ],
    ];

    public function up(): void
    {
        Schema::table('tasks', function (Blueprint $table) {
            $table->string('location')->nullable();
        });

        foreach (self::EXAMPLES as $location => $titles) {
            DB::table('tasks')->whereIn('title', $titles)->update(['location' => $location]);
        }
    }

    public function down(): void
    {
        Schema::table('tasks', fn (Blueprint $table) => $table->dropColumn('location'));
    }
};
