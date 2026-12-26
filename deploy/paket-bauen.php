<?php

/**
 * Baut aus dem letzten Commit ein Update-Paket für „Verwaltung → Update und Sicherung“.
 *
 *     php deploy/paket-bauen.php [Zielordner]
 *
 * Braucht git, Composer und die PHP-Erweiterung zip auf dem eigenen Rechner, nicht auf dem Server.
 */

use App\Support\UpdatePackage;

require __DIR__.'/../vendor/autoload.php';

/** @param list<string> $command */
function run(array $command, string $directory): string
{
    $process = proc_open($command, [1 => ['pipe', 'w']], $pipes, $directory) ?: exit("{$command[0]} fehlt.\n");
    $output = stream_get_contents($pipes[1]);
    if (proc_close($process) !== 0) {
        fwrite(STDERR, 'Fehlgeschlagen: '.implode(' ', $command)."\n");
        exit(1);
    }

    return $output;
}

$project = dirname(__DIR__);
$target = realpath($argv[1] ?? getcwd()) ?: exit("Den Zielordner gibt es nicht.\n");
$build = sys_get_temp_dir().'/paket-'.bin2hex(random_bytes(6));
mkdir($build);

run(['git', 'archive', '--format=tar', "--output={$build}/quelle.tar", 'HEAD'], $project);
mkdir("{$build}/app");
run(['tar', '-xf', "{$build}/quelle.tar", '-C', "{$build}/app"], $build);
run(['composer', 'install', '--no-dev', '--optimize-autoloader', '--no-interaction', '--no-scripts', '--quiet'], "{$build}/app");

$skip = '#^(?:tests/|storage/|bootstrap/cache/|\.devcontainer/|\.github/|phpunit\.xml$|\.editorconfig$|\.git|database/\.gitignore$)#';
$files = [];
foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator("{$build}/app", FilesystemIterator::SKIP_DOTS)) as $file) {
    $path = substr($file->getPathname(), strlen("{$build}/app/"));
    if (preg_match($skip, $path) || ! $file->isFile()) {
        continue;
    }
    UpdatePackage::isAllowedPath($path) || exit("Unerlaubter Pfad: {$path}\n");
    $files[$path] = hash_file('sha256', $file->getPathname());
}
ksort($files);

preg_match("/'version' => '([^']+)'/", file_get_contents("{$build}/app/config/app.php"), $version);
preg_match('/PHP_VERSION_ID >= (\d+)/', file_get_contents("{$build}/app/vendor/composer/platform_check.php"), $php);
$php = (int) $php[1];

$name = "{$target}/karte-kompass-rhs-{$version[1]}.zip";
$zip = new ZipArchive;
$zip->open($name, ZipArchive::CREATE | ZipArchive::OVERWRITE) === true || exit("{$name} lässt sich nicht schreiben.\n");
$zip->addFromString(UpdatePackage::MANIFEST, json_encode([
    'app' => UpdatePackage::APP,
    'version' => $version[1],
    'built' => date('d.m.Y'),
    'php' => intdiv($php, 10000).'.'.(intdiv($php, 100) % 100).'.'.($php % 100),
    'files' => $files,
], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));
foreach (array_keys($files) as $path) {
    $zip->addFile("{$build}/app/{$path}", $path);
}
$zip->close();
run(['rm', '-r', $build], $target);

echo $name, ' (', count($files), ' Dateien, ', number_format(filesize($name) / 1048576, 1, ',', '.'), " MB)\n";
