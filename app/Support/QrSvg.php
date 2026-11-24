<?php

namespace App\Support;

use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;

class QrSvg
{
    public static function dari(string $teks, int $ukuran = 200): string
    {
        $renderer = new ImageRenderer(new RendererStyle($ukuran, 1), new SvgImageBackEnd());
        $svg = (new Writer($renderer))->writeString($teks);

        $svg = preg_replace('/^<\?xml[^>]*\?>\s*/', '', $svg);

        return str_replace('<svg ', '<svg class="h-auto w-full" role="img" aria-label="QR kode pengambilan" ', $svg);
    }
}