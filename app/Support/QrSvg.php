<?php

namespace App\Support;

/**
 * QR generado en el propio servidor con TCPDF (ya es dependencia de Webnu), sin enviar
 * la URL a servicios externos. Devuelve un data URI SVG listo para <img src>.
 */
final class QrSvg
{
    public static function dataUri(string $content, int $moduleSize = 6): string
    {
        $svg = (new \TCPDF2DBarcode($content, 'QRCODE,Q'))->getBarcodeSVGcode($moduleSize, $moduleSize, 'black');

        return 'data:image/svg+xml;base64,' . base64_encode($svg);
    }
}
