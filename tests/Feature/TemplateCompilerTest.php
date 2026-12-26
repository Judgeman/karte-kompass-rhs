<?php

namespace Tests\Feature;

use App\Support\TemplateCompiler;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

class TemplateCompilerTest extends TestCase
{
    public function test_uploaded_template_with_old_date_replaces_the_compiled_page(): void
    {
        $folder = storage_path('framework/testing/vorlagen');
        File::ensureDirectoryExists($folder);
        $template = "{$folder}/seite.blade.php";
        $compiler = app('blade.compiler');
        $this->assertInstanceOf(TemplateCompiler::class, $compiler);

        try {
            File::put($template, 'alt');
            $compiler->compile($template);
            $compiled = $compiler->getCompiledPath($template);
            touch($compiled, time() + 10);
            clearstatcache();
            $this->assertFalse($compiler->isExpired($template));

            // Vor einer Stunde geöffnet, gerade eben mit einem Datum von gestern hochgeladen
            File::put($template, 'neu');
            touch($template, time() - 86400);
            touch($compiled, time() - 3600);
            clearstatcache();
            $this->assertTrue($compiler->isExpired($template));
        } finally {
            File::delete([$template, $compiler->getCompiledPath($template)]);
            File::deleteDirectory($folder);
        }
    }
}
