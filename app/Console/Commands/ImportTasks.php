<?php

namespace App\Console\Commands;

use App\Support\TaskImporter;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use InvalidArgumentException;

#[Signature('app:import-tasks {files* : Eine oder mehrere JSON-Dateien, zum Beispiel aufgaben/*.json}')]
#[Description('Spielt Aufgaben aus JSON-Dateien ein, ohne Bestehendes zu ändern')]
class ImportTasks extends Command
{
    public function handle(TaskImporter $importer): int
    {
        $status = self::SUCCESS;

        foreach ($this->argument('files') as $file) {
            try {
                $result = $importer->import($file);
                $this->info("{$file}: {$result['created']} neu, {$result['skipped']} schon vorhanden");
            } catch (InvalidArgumentException $exception) {
                $this->error("{$file}: nichts eingespielt. {$exception->getMessage()}");
                $status = self::FAILURE;
            }
        }

        return $status;
    }
}
