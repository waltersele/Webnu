<?php

namespace App\Support\Pdf;

use TCPDF;

/**
 * TCPDF con pie de página común a los PDF de Webnu (carta impresa y tabla de alérgenos):
 * QR a la carta digital, texto y número de página.
 */
class WebnuPdf extends TCPDF
{
    private ?string $footerQrUrl = null;

    private string $footerText = '';

    /** @var array{0: int, 1: int, 2: int} */
    private array $footerColor = [100, 116, 139];

    public function setWebnuFooter(?string $qrUrl, string $text, string $hexColor = '#64748b'): void
    {
        $this->footerQrUrl = $qrUrl;
        $this->footerText = $text;
        $this->footerColor = self::rgb($hexColor);
        $this->setPrintFooter(true);
    }

    /**
     * Quita la última página si writeHTML la ha abierto sin contenido (pasa cuando la última
     * tabla acaba justo en el límite del salto de página).
     */
    public function removeTrailingEmptyPage(float $startY): void
    {
        // TCPDF puede abrir páginas al medir una tabla «nobr» y dejar el cursor en la anterior.
        while ($this->getNumPages() > $this->getPage()) {
            $this->deletePage($this->getNumPages());
        }
        // O dejar el cursor al principio de una página nueva sin nada escrito.
        $pages = $this->getNumPages();
        if ($pages > 1 && $this->GetY() <= $startY + 1) {
            $this->deletePage($pages);
        }
        $this->lastPage();
    }

    public function Footer(): void
    {
        $bottom = $this->getPageHeight() - 14;
        $left = $this->original_lMargin;
        $right = $this->getPageWidth() - $this->original_rMargin;

        $this->SetDrawColor(...$this->footerColor);
        $this->SetLineWidth(0.2);
        $this->Line($left, $bottom - 1.5, $right, $bottom - 1.5);

        $textX = $left;
        if ($this->footerQrUrl) {
            $this->write2DBarcode($this->footerQrUrl, 'QRCODE,M', $left, $bottom, 11, 11);
            $textX = $left + 14;
        }

        $this->SetTextColor(...$this->footerColor);
        $this->SetFont('dejavusans', '', 7.5);
        $this->SetXY($textX, $bottom + 1.5);
        $this->MultiCell($right - $textX - 25, 0, $this->footerText, 0, 'L');
        $this->SetXY($right - 25, $bottom + 1.5);
        $this->Cell(25, 0, $this->getAliasNumPage() . ' / ' . $this->getAliasNbPages(), 0, 0, 'R');
    }

    /** @return array{0: int, 1: int, 2: int} */
    public static function rgb(string $hex): array
    {
        $hex = ltrim(trim($hex), '#');
        if (strlen($hex) === 3) {
            $hex = $hex[0] . $hex[0] . $hex[1] . $hex[1] . $hex[2] . $hex[2];
        }
        if (! preg_match('/^[0-9a-f]{6}$/i', $hex)) {
            return [37, 99, 235];
        }

        return [hexdec(substr($hex, 0, 2)), hexdec(substr($hex, 2, 2)), hexdec(substr($hex, 4, 2))];
    }

    /** Color válido en #rrggbb, o el de respaldo. */
    public static function hex(?string $hex, string $fallback = '#2563eb'): string
    {
        $hex = trim((string) $hex);

        return preg_match('/^#?[0-9a-f]{6}$/i', $hex) ? '#' . strtolower(ltrim($hex, '#')) : $fallback;
    }

    /** Mezcla el color con blanco (0 = blanco, 1 = el color). */
    public static function tint(string $hex, float $amount): string
    {
        [$r, $g, $b] = self::rgb($hex);
        $mix = fn (int $c) => (int) round(255 - (255 - $c) * $amount);

        return sprintf('#%02x%02x%02x', $mix($r), $mix($g), $mix($b));
    }

    /** Si el color es demasiado claro para texto sobre blanco, lo oscurece. */
    public static function readable(string $hex): string
    {
        [$r, $g, $b] = self::rgb($hex);
        $luminance = (0.299 * $r + 0.587 * $g + 0.114 * $b) / 255;
        if ($luminance < 0.6) {
            return $hex;
        }
        $f = 0.6 / $luminance * 0.75;

        return sprintf('#%02x%02x%02x', (int) ($r * $f), (int) ($g * $f), (int) ($b * $f));
    }
}
