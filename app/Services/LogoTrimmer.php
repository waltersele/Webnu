<?php

namespace App\Services;

/**
 * Quita el margen liso (un color uniforme o transparente) alrededor de un logo,
 * dejando un poco de aire. Muchos logos llegan como lienzos grandes con el
 * dibujo pequeño en el centro y en la carta se ven diminutos.
 *
 * Solo recorta si el borde es claramente uniforme (las 4 esquinas iguales) y
 * si el recorte quita al menos un 10 % del área. Nunca amplía la imagen.
 */
class LogoTrimmer
{
    /** Diferencia máxima por canal para considerar un píxel "igual al fondo". */
    public const TOLERANCE = 28;

    /** Aire que se deja alrededor del dibujo, en proporción al lado mayor recortado. */
    public const PADDING = 0.06;

    /** Recorte mínimo (proporción del área) para que merezca la pena. */
    public const MIN_GAIN = 0.10;

    /**
     * Recorta el archivo en su sitio. Devuelve true si lo ha cambiado.
     */
    public function trim(string $absolutePath): bool
    {
        $box = $this->contentBox($absolutePath);
        if ($box === null) {
            return false;
        }

        [$im, $type, $x, $y, $w, $h] = $box;

        $crop = imagecreatetruecolor($w, $h);
        imagealphablending($crop, false);
        imagesavealpha($crop, true);
        $transparent = imagecolorallocatealpha($crop, 0, 0, 0, 127);
        imagefilledrectangle($crop, 0, 0, $w, $h, $transparent);
        imagecopy($crop, $im, 0, 0, $x, $y, $w, $h);
        imagedestroy($im);

        $ok = match ($type) {
            IMAGETYPE_PNG => imagepng($crop, $absolutePath, 6),
            IMAGETYPE_JPEG => imagejpeg($crop, $absolutePath, 90),
            IMAGETYPE_WEBP => function_exists('imagewebp') && imagewebp($crop, $absolutePath, 90),
            IMAGETYPE_GIF => imagegif($crop, $absolutePath),
            default => false,
        };
        imagedestroy($crop);

        return (bool) $ok;
    }

    /**
     * Caja del dibujo con su aire, o null si no hay nada que recortar.
     *
     * @return array{0:\GdImage,1:int,2:int,3:int,4:int,5:int}|null
     */
    public function contentBox(string $absolutePath): ?array
    {
        if (! function_exists('imagecreatefromstring') || ! is_readable($absolutePath)) {
            return null;
        }

        $info = @getimagesize($absolutePath);
        $type = is_array($info) ? (int) $info[2] : 0;
        if (! in_array($type, [IMAGETYPE_PNG, IMAGETYPE_JPEG, IMAGETYPE_WEBP, IMAGETYPE_GIF], true)) {
            return null;
        }

        $binary = @file_get_contents($absolutePath);
        $im = $binary ? @imagecreatefromstring($binary) : false;
        if ($im === false) {
            return null;
        }
        imagealphablending($im, false);
        imagesavealpha($im, true);

        $w = imagesx($im);
        $h = imagesy($im);
        if ($w < 16 || $h < 16) {
            imagedestroy($im);

            return null;
        }

        $bg = $this->uniformCorner($im, $w, $h);
        if ($bg === null) {
            imagedestroy($im);

            return null;
        }

        $isBg = fn (int $px, int $py): bool => $this->matches(imagecolorat($im, $px, $py), $bg);
        $step = max(1, (int) floor(min($w, $h) / 400));

        $top = 0;
        while ($top < $h && $this->rowIsBg($isBg, $top, $w, $step)) {
            $top++;
        }
        if ($top >= $h) {
            imagedestroy($im);

            return null; // Imagen lisa: nada que recortar.
        }
        $bottom = $h - 1;
        while ($bottom > $top && $this->rowIsBg($isBg, $bottom, $w, $step)) {
            $bottom--;
        }
        $left = 0;
        while ($left < $w && $this->colIsBg($isBg, $left, $top, $bottom, $step)) {
            $left++;
        }
        $right = $w - 1;
        while ($right > $left && $this->colIsBg($isBg, $right, $top, $bottom, $step)) {
            $right--;
        }

        $cw = $right - $left + 1;
        $ch = $bottom - $top + 1;
        $pad = (int) round(max($cw, $ch) * self::PADDING);

        $x = max(0, $left - $pad);
        $y = max(0, $top - $pad);
        $nw = min($w, $right + $pad + 1) - $x;
        $nh = min($h, $bottom + $pad + 1) - $y;

        if (($nw * $nh) > ($w * $h) * (1 - self::MIN_GAIN)) {
            imagedestroy($im);

            return null;
        }

        return [$im, $type, $x, $y, $nw, $nh];
    }

    /**
     * Color de fondo si las 4 esquinas coinciden (o son transparentes); si no, null.
     *
     * @return array{0:int,1:int,2:int,3:int}|null [r, g, b, alpha]
     */
    private function uniformCorner(\GdImage $im, int $w, int $h): ?array
    {
        $corners = [
            imagecolorat($im, 0, 0),
            imagecolorat($im, $w - 1, 0),
            imagecolorat($im, 0, $h - 1),
            imagecolorat($im, $w - 1, $h - 1),
        ];
        $ref = $this->rgba($corners[0]);
        foreach ($corners as $c) {
            if (! $this->matches($c, $ref)) {
                return null;
            }
        }

        return $ref;
    }

    /** @param array{0:int,1:int,2:int,3:int} $bg */
    private function matches(int $color, array $bg): bool
    {
        $c = $this->rgba($color);

        // Fondo transparente: vale cualquier píxel casi transparente.
        if ($bg[3] >= 120) {
            return $c[3] >= 110;
        }
        if ($c[3] >= 110) {
            return false;
        }

        return abs($c[0] - $bg[0]) <= self::TOLERANCE
            && abs($c[1] - $bg[1]) <= self::TOLERANCE
            && abs($c[2] - $bg[2]) <= self::TOLERANCE;
    }

    /** @return array{0:int,1:int,2:int,3:int} */
    private function rgba(int $color): array
    {
        return [($color >> 16) & 0xFF, ($color >> 8) & 0xFF, $color & 0xFF, ($color >> 24) & 0x7F];
    }

    private function rowIsBg(callable $isBg, int $y, int $w, int $step): bool
    {
        for ($x = 0; $x < $w; $x += $step) {
            if (! $isBg($x, $y)) {
                return false;
            }
        }

        return true;
    }

    private function colIsBg(callable $isBg, int $x, int $top, int $bottom, int $step): bool
    {
        for ($y = $top; $y <= $bottom; $y += $step) {
            if (! $isBg($x, $y)) {
                return false;
            }
        }

        return true;
    }
}
