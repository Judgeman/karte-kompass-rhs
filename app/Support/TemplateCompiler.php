<?php

namespace App\Support;

use Illuminate\View\Compilers\BladeCompiler;

/**
 * Laravel übersetzt eine Vorlage nur neu, wenn sie ein jüngeres Datum hat. SFTP-Programme behalten aber oft das Datum
 * vom eigenen Rechner, dann bliebe nach einem Update die alte Seite stehen. Hier zählt deshalb zusätzlich, wann die Datei
 * auf dem Server ankam.
 */
class TemplateCompiler extends BladeCompiler
{
    public function isExpired($path)
    {
        return parent::isExpired($path)
            || ($this->shouldCheckTimestamps && filectime($path) >= $this->files->lastModified($this->getCompiledPath($path)));
    }
}
