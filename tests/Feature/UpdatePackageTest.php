<?php

namespace Tests\Feature;

use App\Models\User;
use App\Support\Backups;
use App\Support\DatabaseUpdate;
use App\Support\FileSwap;
use App\Support\UpdatePackage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use PharData;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class UpdatePackageTest extends TestCase
{
    use RefreshDatabase;

    private string $temp;

    /** Eine kleine Installation, damit die Tests nie die echten Programmdateien anfassen */
    private string $base;

    protected function setUp(): void
    {
        parent::setUp();
        $this->temp = sys_get_temp_dir().'/update-test-'.bin2hex(random_bytes(6));
        $this->base = "{$this->temp}/app";
        $this->app->useStoragePath("{$this->temp}/storage");
        File::ensureDirectoryExists("{$this->temp}/storage/framework");
        File::ensureDirectoryExists("{$this->temp}/storage/app/updates");
        $this->write(['public/index.php' => 'alt', 'vendor/autoload.php' => 'gleich', 'app/Weg.php' => 'weg', '.env' => 'geheim', 'bootstrap/cache/config.php' => 'x']);
        $this->app->bind(UpdatePackage::class, fn ($app) => new UpdatePackage($app->make(Backups::class), $app->make(DatabaseUpdate::class), $this->base));
        $this->actingAs(User::factory()->admin()->create(['password' => 'richtig-123']));
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->temp);
        parent::tearDown();
    }

    /** @param array<string, string> $files */
    private function write(array $files): void
    {
        foreach ($files as $path => $content) {
            File::ensureDirectoryExists(dirname("{$this->base}/{$path}"));
            File::put("{$this->base}/{$path}", $content);
        }
    }

    /**
     * @param  array<string, string>  $files
     * @param  array<string, mixed>  $manifest
     * @return string Inhalt der Zip-Datei
     */
    private function package(array $files = [], array $manifest = []): string
    {
        $files += ['public/index.php' => 'neu', 'vendor/autoload.php' => 'gleich', 'app/Neu.php' => 'dazu'];
        foreach (File::files(database_path('migrations')) as $migration) {
            $files["database/migrations/{$migration->getFilename()}"] = 'egal';
        }
        $manifest += ['app' => 'karte-kompass-rhs', 'version' => '99.0.0', 'built' => '01.01.2027', 'php' => '8.3.0',
            'files' => array_map(fn (string $content) => hash('sha256', $content), $files)];
        $name = "{$this->temp}/".bin2hex(random_bytes(6)).'.zip';
        $zip = new PharData($name);
        foreach ([...$files, 'paket.json' => json_encode($manifest)] as $path => $content) {
            $zip[$path] = $content;
        }
        unset($zip);

        return File::get($name);
    }

    private function upload(string $content, int $size = 1000)
    {
        $parts = str_split($content, $size);
        foreach ($parts as $i => $part) {
            $response = $this->postJson('/admin/aktualisieren/paket', [
                'part' => UploadedFile::fake()->createWithContent('teil', $part), 'offset' => $i * $size, 'last' => $i === count($parts) - 1 ? 1 : 0,
            ]);
        }

        return $response;
    }

    private function fileSwap(): FileSwap
    {
        return new FileSwap("{$this->temp}/storage/app/updates/work");
    }

    public function test_only_admins_reach_updates_and_backups(): void
    {
        $this->actingAs(User::factory()->create());
        $this->get('/admin/aktualisieren')->assertForbidden();
        $this->postJson('/admin/aktualisieren/paket')->assertForbidden();
        $this->postJson('/admin/aktualisieren/start')->assertForbidden();
        $this->postJson('/admin/aktualisieren/abschluss')->assertForbidden();
        $this->post('/admin/sicherungen')->assertForbidden();
    }

    public function test_complete_update(): void
    {
        File::put("{$this->temp}/storage/app/updates/installiert.json", json_encode(['files' => ['app/Weg.php' => 'x', 'public/index.php' => 'anders', '.env' => 'x']]));
        $this->upload($this->package())->assertOk();
        $this->get('/admin/aktualisieren')->assertOk()->assertSee('Paket mit Version 99.0.0')
            ->assertSee('1 geändert')->assertSee('1 entfallen')->assertSee('werden ersetzt: public/index.php');

        $this->postJson('/admin/aktualisieren/start', ['password' => 'falsch'])->assertStatus(422)->assertJson(['message' => 'Das Passwort stimmt nicht.']);
        $this->assertFileDoesNotExist("{$this->temp}/storage/framework/maintenance.php");

        $this->postJson('/admin/aktualisieren/start', ['password' => 'richtig-123'])->assertOk()->assertCookie(FileSwap::COOKIE, encrypted: false);
        $this->assertFileExists("{$this->temp}/storage/framework/maintenance.php");
        $this->assertSame('alt', File::get("{$this->base}/public/index.php"));

        $this->fileSwap()->replace();
        $this->fileSwap()->replace();
        $this->assertSame('neu', File::get("{$this->base}/public/index.php"));
        $this->assertSame('dazu', File::get("{$this->base}/app/Neu.php"));
        $this->assertFileDoesNotExist("{$this->base}/app/Weg.php");
        $this->assertFileDoesNotExist("{$this->base}/bootstrap/cache/config.php");
        $this->assertSame('geheim', File::get("{$this->base}/.env"));

        $this->postJson('/admin/aktualisieren/abschluss')->assertOk()->assertCookieExpired(FileSwap::COOKIE);
        $this->postJson('/admin/aktualisieren/abschluss')->assertOk();
        $this->assertFileDoesNotExist("{$this->temp}/storage/framework/maintenance.php");
        $this->assertSame(['installiert.json'], array_map(fn ($file) => $file->getFilename(), File::allFiles("{$this->temp}/storage/app/updates")));
        $this->get('/admin/aktualisieren')->assertSee('Update eingespielt')->assertSee('data-update-upload', false);
    }

    public function test_roll_back_restores_every_file(): void
    {
        $before = $this->contents();
        $this->upload($this->package())->assertOk();
        $this->postJson('/admin/aktualisieren/start', ['password' => 'richtig-123'])->assertOk();
        $this->fileSwap()->replace();
        $this->fileSwap()->rollBack('Zurückgenommen.');

        unset($before['bootstrap/cache/config.php']);
        $this->assertSame($before, $this->contents());
        $this->assertFileDoesNotExist("{$this->temp}/storage/framework/maintenance.php");
        $this->postJson('/admin/aktualisieren/abschluss')->assertStatus(422);
        $this->get('/admin/aktualisieren')->assertSee('Zurückgenommen.')->assertSee('Jetzt aktualisieren');
        $this->postJson('/admin/aktualisieren/start', ['password' => 'richtig-123'])->assertOk();
    }

    /** @return array<string, string> */
    private function contents(): array
    {
        return collect(File::allFiles($this->base, true))->mapWithKeys(fn ($file) => [$file->getRelativePathname() => $file->getContents()])->sortKeys()->all();
    }

    public function test_foreign_and_damaged_files_are_rejected(): void
    {
        $this->upload('kein Zip')->assertStatus(422)->assertJson(['message' => 'Das ist kein Update-Paket für diese App.']);
        $this->upload($this->package(manifest: ['app' => 'andere']))->assertStatus(422);
        $this->assertFileDoesNotExist("{$this->temp}/storage/app/updates/paket.zip");

        $files = ['public/index.php' => str_repeat('0', 64), 'vendor/autoload.php' => hash('sha256', 'gleich')];
        foreach (File::files(database_path('migrations')) as $migration) {
            $files["database/migrations/{$migration->getFilename()}"] = hash('sha256', 'egal');
        }
        $this->upload($this->package(manifest: ['files' => $files]))->assertOk();
        $this->assertStringContainsString('beschädigt', $this->postJson('/admin/aktualisieren/start', ['password' => 'richtig-123'])->assertStatus(422)->json('message'));
        $this->assertSame('alt', File::get("{$this->base}/public/index.php"));
        $this->assertFileDoesNotExist("{$this->temp}/storage/framework/maintenance.php");
    }

    public function test_unsuitable_packages_cannot_be_started(): void
    {
        foreach ([['version' => '0.0.1'], ['php' => '99.0.0']] as $manifest) {
            $this->upload($this->package(manifest: $manifest))->assertOk();
            $this->get('/admin/aktualisieren')->assertSee(isset($manifest['php']) ? 'braucht PHP 99.0.0' : 'älter als die laufende Version')->assertDontSee('Jetzt aktualisieren');
            $this->postJson('/admin/aktualisieren/start', ['password' => 'richtig-123'])->assertStatus(422);
        }
        $this->delete('/admin/aktualisieren/paket')->assertRedirect('/admin/aktualisieren');
        $this->get('/admin/aktualisieren')->assertSee('data-update-upload', false);
    }

    public function test_parts_must_arrive_in_order(): void
    {
        $send = fn (string $part, int $offset) => $this->postJson('/admin/aktualisieren/paket', ['part' => UploadedFile::fake()->createWithContent('teil', $part), 'offset' => $offset, 'last' => 0]);
        $send('abc', 0)->assertOk();
        $send('def', 3)->assertOk();
        $send('def', 3)->assertOk();
        $send('ghi', 9)->assertStatus(422);
        $this->assertSame('abcdef', File::get("{$this->temp}/storage/app/updates/paket.teil"));
    }

    #[DataProvider('paths')]
    public function test_protected_paths(string $path, bool $allowed): void
    {
        $this->assertSame($allowed, UpdatePackage::isAllowedPath($path));
    }

    /** @return list<array{string, bool}> */
    public static function paths(): array
    {
        return [
            ['app/Models/User.php', true], ['public/.htaccess', true], ['.env.example', true], ['database/migrations/x.php', true], ['vendor/a..b/c.php', true],
            ['.env', false], ['.env.production', false], ['storage/app/x', false], ['database/database.sqlite', false], ['bootstrap/cache/x.php', false],
            ['../x', false], ['app/../../x', false], ['app/./x', false], ['/etc/passwd', false], ['app\\x', false], ['app//x', false], ['app/', false], ['', false], ['c:x', false], ['.git/config', false],
        ];
    }
}
