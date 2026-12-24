<?php

namespace Database\Seeders;

use App\Support\TaskImporter;
use Illuminate\Database\Seeder;

/** Beispielaufgaben aus dem Ordner aufgaben/, keine Benutzer. */
class DatabaseSeeder extends Seeder
{
    public function run(TaskImporter $importer): void
    {
        foreach (glob(base_path('aufgaben/*.json')) as $file) {
            $importer->import($file);
        }
    }
}
