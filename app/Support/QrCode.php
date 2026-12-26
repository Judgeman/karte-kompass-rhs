<?php

namespace App\Support;

use chillerlan\QRCode\Common\EccLevel;
use chillerlan\QRCode\Output\QRMarkupSVG;
use chillerlan\QRCode\QRCode as Generator;
use chillerlan\QRCode\QROptions;
use Illuminate\Support\HtmlString;

/** QR-Codes entstehen auf dem eigenen Server, damit kein fremder Dienst die Links sieht. */
final class QrCode
{
    public static function svg(string $content): HtmlString
    {
        return new HtmlString((new Generator(new QROptions([
            'outputInterface' => QRMarkupSVG::class,
            'outputBase64' => false,
            'svgAddXmlHeader' => false,
            'eccLevel' => EccLevel::M,
        ])))->render($content));
    }
}
