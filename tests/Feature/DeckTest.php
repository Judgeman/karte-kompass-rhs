<?php

namespace Tests\Feature;

use App\Models\Deck;
use App\Models\Slide;
use App\Models\SlideImage;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class DeckTest extends TestCase
{
    use RefreshDatabase;

    private Deck $deck;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        $this->deck = Deck::create(['title' => 'Kurs']);
        $this->actingAs(User::factory()->admin()->create());
    }

    private function slide(string $title, array $attributes = []): Slide
    {
        return $this->deck->slides()->create(['title' => $title, 'position' => $this->deck->slides()->count() + 1, ...$attributes]);
    }

    /** @return list<string> */
    private function titles(?Deck $deck = null): array
    {
        $slides = ($deck ?? $this->deck)->slides()->get();
        $this->assertSame(range(1, $slides->count()), $slides->pluck('position')->all());

        return $slides->pluck('title')->all();
    }

    private function withImage(Slide $slide, int $width = 40): SlideImage
    {
        $this->put("/admin/folien/{$slide->deck_id}/seiten/{$slide->id}", [
            'layout' => 'content', 'title' => $slide->title, 'uploads' => [UploadedFile::fake()->image('karte.png', $width, 30)],
        ])->assertSessionHasNoErrors();

        return $slide->images()->get()->last();
    }

    public function test_users_see_only_published_decks(): void
    {
        $slide = $this->slide('Karten', ['body' => "- Maßstab\n    - **wichtig**"]);
        $image = $this->withImage($slide);
        $user = User::factory()->create();

        $this->get("/folien/{$this->deck->id}")->assertOk()->assertSee('Entwurf');
        $this->get("/folien/bilder/{$image->id}")->assertOk();

        $this->actingAs($user);
        $this->get('/kategorien')->assertDontSee('>Folien</a>', false);
        $this->get('/folien')->assertOk()->assertDontSee('Kurs');
        $this->get("/folien/{$this->deck->id}")->assertNotFound();
        $this->get("/folien/bilder/{$image->id}")->assertNotFound();

        $this->deck->update(['is_published' => true]);
        $this->get('/kategorien')->assertSee('>Folien</a>', false);
        $this->get('/folien')->assertSee('Kurs')->assertSee('1 Folie');
        $this->get("/folien/{$this->deck->id}")->assertOk()->assertSee('Karten')->assertDontSee('Entwurf')->assertDontSee('Bearbeiten');
        $this->get("/folien/bilder/{$image->id}")->assertOk()->assertHeader('Content-Type', 'image/png');

        auth()->logout();
        $this->get("/folien/bilder/{$image->id}")->assertRedirect('/anmelden');
    }

    public function test_deck_can_be_downloaded_as_pdf(): void
    {
        $this->deck->update(['title' => 'Größe & Maßstab', 'is_published' => true]);
        $this->get("/folien/{$this->deck->id}")->assertDontSee('data-pdf-button', false);

        $this->slide('Karten');
        $page = $this->actingAs(User::factory()->create())->get("/folien/{$this->deck->id}")
            ->assertSee('Als PDF herunterladen')->assertSee('data-pdf-name="groesse-massstab.pdf"', false)->getContent();

        preg_match_all('/data-pdf-(?:script|library|fonts|contours)="([^"]+)"/', $page, $files);
        $this->assertCount(4, $files[1]);
        foreach ($files[1] as $url) {
            $this->assertFileExists(public_path(parse_url($url, PHP_URL_PATH)));
        }
    }

    public function test_pdf_download_can_be_switched_off(): void
    {
        $this->slide('Karten');
        $url = "/admin/folien/{$this->deck->id}";
        $this->put($url, ['title' => 'Kurs', 'is_published' => 1])->assertSessionHasNoErrors();
        $this->assertFalse($this->deck->refresh()->offers_pdf);
        $this->get("/folien/{$this->deck->id}")->assertSee('data-pdf-button', false)->assertSee('sehen nur Admins');
        $this->assertFalse($this->deck->duplicate()->offers_pdf);

        $json = $this->get("{$url}/datei")->streamedContent();
        $this->post('/admin/folien/einspielen', ['file' => UploadedFile::fake()->createWithContent('folien.json', $json)]);
        $this->assertFalse(Deck::latest('id')->first()->offers_pdf);

        $user = User::factory()->create();
        $this->actingAs($user)->get("/folien/{$this->deck->id}")->assertOk()->assertDontSee('data-pdf', false);
        $this->get('/folien')->assertSee('Kurs')->assertDontSee('als PDF');

        $this->deck->update(['offers_pdf' => true]);
        $this->get("/folien/{$this->deck->id}")->assertSee('data-pdf-button', false);
        $this->get('/folien')->assertSee('auch als PDF');
    }

    public function test_only_admins_manage_slides(): void
    {
        $slide = $this->slide('Karten');
        $this->actingAs(User::factory()->create());

        $this->get('/admin/folien')->assertForbidden();
        $this->post('/admin/folien', ['title' => 'X'])->assertForbidden();
        $this->put("/admin/folien/{$this->deck->id}", ['title' => 'X', 'is_published' => 1])->assertForbidden();
        $this->get("/admin/folien/{$this->deck->id}/datei")->assertForbidden();
        $this->delete("/admin/folien/{$this->deck->id}/seiten/{$slide->id}")->assertForbidden();
        $this->assertFalse($this->deck->fresh()->is_published);
        $this->assertModelExists($slide);
    }

    public function test_manage_a_deck(): void
    {
        $this->post('/admin/folien', ['title' => 'Neu'])->assertRedirect('/admin/folien/'.Deck::max('id'));
        $this->get('/admin/folien')->assertSee('Neu')->assertSee('Kurs');
        $this->put("/admin/folien/{$this->deck->id}", ['title' => 'Kurs 2027', 'description' => 'Grundlagen', 'is_published' => 1])->assertSessionHasNoErrors();
        $this->assertSame(['Kurs 2027', 'Grundlagen', true], array_values($this->deck->refresh()->only(['title', 'description', 'is_published'])));
        $this->get("/admin/folien/{$this->deck->id}")->assertOk()->assertSee('Noch keine Folien');
    }

    public function test_slides_are_added_moved_copied_and_deleted(): void
    {
        [$a, , $c] = [$this->slide('A'), $this->slide('B'), $this->slide('C')];
        $url = "/admin/folien/{$this->deck->id}/seiten";

        $this->get("{$url}/neu?position=2")->assertOk()->assertSee('name="position" value="2"', false);
        $this->post($url, ['layout' => 'section', 'title' => 'Neu', 'position' => 2])->assertSessionHasNoErrors();
        $this->assertSame(['A', 'Neu', 'B', 'C'], $this->titles());

        $this->post("{$url}/{$a->id}/platz", ['position' => 3])->assertRedirect("/admin/folien/{$this->deck->id}#folie-{$a->id}");
        $this->assertSame(['Neu', 'B', 'A', 'C'], $this->titles());
        $this->postJson("{$url}/{$c->id}/platz", ['position' => 1])->assertNoContent();
        $this->assertSame(['C', 'Neu', 'B', 'A'], $this->titles());

        $this->post("{$url}/{$c->id}/kopie");
        $this->assertSame(['C', 'C', 'Neu', 'B', 'A'], $this->titles());

        $this->delete("{$url}/{$c->id}");
        $this->assertSame(['C', 'Neu', 'B', 'A'], $this->titles());
        $this->delete("{$url}/{$a->id}");
        $this->assertSame(['C', 'Neu', 'B'], $this->titles());
        $this->get("/admin/folien/{$this->deck->id}")->assertOk()->assertSee('layout-section');
    }

    public function test_slide_of_another_deck_is_not_reachable(): void
    {
        $slide = $this->slide('A');
        $other = Deck::create(['title' => 'Anderer']);

        $this->get("/admin/folien/{$other->id}/seiten/{$slide->id}")->assertNotFound();
        $this->delete("/admin/folien/{$other->id}/seiten/{$slide->id}")->assertNotFound();
    }

    public function test_edit_text_and_images(): void
    {
        [$slide, $second] = [$this->slide('Alt'), $this->slide('Danach')];
        $url = "/admin/folien/{$this->deck->id}/seiten/{$slide->id}";
        $first = $this->withImage($slide);
        $image = $this->withImage($slide, 50);
        Storage::disk('local')->assertExists("folien/{$first->file}");

        $this->put($url, [
            'layout' => 'content', 'title' => 'Neu', 'body' => '- Punkt', 'aside' => 'rechts', 'next' => 1,
            'images' => [$first->id => ['alt' => 'x', 'remove' => 1], $image->id => ['alt' => 'Eine Karte']],
        ])->assertRedirect("/admin/folien/{$this->deck->id}/seiten/{$second->id}");

        $slide->refresh();
        $this->assertSame(['Neu', '- Punkt', 'rechts'], [$slide->title, $slide->body, $slide->aside]);
        $this->assertSame(['Eine Karte'], $slide->images->pluck('alt')->all());
        Storage::disk('local')->assertMissing("folien/{$first->file}");
        $this->get($url)->assertOk()->assertSee('Eine Karte')->assertSee('Folie 1 von 2');

        $this->from($url)->put($url, ['layout' => 'content', 'uploads' => [UploadedFile::fake()->createWithContent('bild.svg', '<svg xmlns="http://www.w3.org/2000/svg"/>')]])
            ->assertRedirect($url)->assertSessionHasErrors('uploads');
        $this->assertSame('Neu', $slide->fresh()->title);
        $this->put($url, ['layout' => 'unbekannt'])->assertSessionHasErrors('layout');
    }

    public function test_preview_shows_unsaved_input(): void
    {
        $slide = $this->slide('Alt');
        $image = $this->withImage($slide);
        $input = ['slide' => $slide->id, 'layout' => 'content', 'title' => 'Entwurf', 'body' => '**fett** <script>alert(1)</script>'];

        $this->post("/admin/folien/{$this->deck->id}/vorschau", $input)->assertOk()
            ->assertSee('Entwurf')->assertSee('<strong>fett</strong>', false)->assertDontSee('<script>', false)->assertSee("bilder/{$image->id}");
        $this->post("/admin/folien/{$this->deck->id}/vorschau", [...$input, 'images' => [$image->id => ['remove' => 1]]])
            ->assertDontSee("bilder/{$image->id}");
        $this->assertSame('Alt', $slide->fresh()->title);
    }

    public function test_copied_decks_share_images_until_the_last_one_is_deleted(): void
    {
        $this->deck->update(['is_published' => true]);
        $slide = $this->slide('A');
        $image = $this->withImage($slide);
        $this->slide('B');

        $this->post("/admin/folien/{$this->deck->id}/kopie")->assertRedirect();
        $copy = Deck::latest('id')->first();
        $this->assertSame('Kurs (Kopie)', $copy->title);
        $this->assertFalse($copy->is_published);
        $this->assertSame(['A', 'B'], $this->titles($copy));

        $this->delete("/admin/folien/{$this->deck->id}")->assertRedirect('/admin/folien');
        $this->assertSame(1, SlideImage::count());
        Storage::disk('local')->assertExists("folien/{$image->file}");

        $this->delete("/admin/folien/{$copy->id}/seiten/{$copy->slides()->first()->id}");
        Storage::disk('local')->assertMissing("folien/{$image->file}");
    }

    public function test_export_and_import(): void
    {
        $slide = $this->slide('A', ['layout' => 'cover', 'body' => 'Text', 'aside' => 'rechts']);
        $this->withImage($slide);
        $this->post("/admin/folien/{$this->deck->id}/seiten/{$slide->id}/kopie");
        $slide->refresh()->update(['layout' => 'cover', 'body' => 'Text', 'aside' => 'rechts']);
        $json = $this->get("/admin/folien/{$this->deck->id}/datei")->assertDownload('folien-kurs-'.now()->format('Y-m-d').'.json')->streamedContent();
        $this->assertCount(1, json_decode($json, true)['files']);
        $this->delete("/admin/folien/{$this->deck->id}");
        $this->assertSame([], Storage::disk('local')->allFiles());

        $this->post('/admin/folien/einspielen', ['file' => UploadedFile::fake()->createWithContent('folien.json', $json)])
            ->assertSessionHas('status', '2 Folien eingespielt. Der Foliensatz ist noch ein Entwurf.');
        $deck = Deck::sole();
        $this->assertFalse($deck->is_published);
        $this->assertSame(['A', 'A'], $this->titles($deck));
        $this->assertSame(['cover', 'Text', 'rechts'], array_values($deck->slides()->first()->only(['layout', 'body', 'aside'])));
        $this->get('/folien/bilder/'.SlideImage::first()->id)->assertOk();
    }

    public function test_broken_files_change_nothing(): void
    {
        $slides = [['layout' => 'content', 'title' => 'A', 'images' => [['file' => 'fehlt.png']]]];
        foreach ([
            '{' => 'Kein gültiges JSON',
            '[]' => 'kein Foliensatz',
            json_encode(['deck' => ['title' => 'X'], 'slides' => $slides]) => 'Bild von Folie 1 fehlt',
            json_encode(['deck' => ['title' => 'X'], 'slides' => $slides, 'files' => ['fehlt.png' => base64_encode('<svg/>')]]) => 'Erlaubt sind Bilder',
        ] as $content => $message) {
            $this->post('/admin/folien/einspielen', ['file' => UploadedFile::fake()->createWithContent('folien.json', $content)]);
            $this->assertStringContainsString($message, session('error'));
        }
        $this->assertSame(1, Deck::count());
        $this->assertSame([], Storage::disk('local')->allFiles());
        $this->post('/admin/folien/einspielen', ['dropped' => '../../.env'])->assertNotFound();
        $this->post('/admin/folien/einspielen')->assertSessionHasErrors('file');
    }
}
