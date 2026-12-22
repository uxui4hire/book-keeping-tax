<?php
declare(strict_types=1);

/** Per-page share images (1200×630): the brand template with the page's headline in the blue band. Cached on disk. */
final class OgImage
{
    public static function serve(string $title, string $sub = ''): never
    {
        $title = mb_substr(trim($title), 0, 70);
        $sub = mb_substr(trim($sub), 0, 90);
        $file = STORAGE . '/cache/og/' . md5($title . '|' . $sub . '|v2') . '.jpg';
        if (!is_file($file)) {
            if (!function_exists('imagettftext')) { self::fallback(); }
            $img = imagecreatefrompng(DATA . '/og-template.png');
            $white = imagecolorallocate($img, 255, 255, 255);
            $soft = imagecolorallocate($img, 196, 222, 240);
            $bold = DATA . '/fonts/Lexend-ExtraBold.ttf';
            $med = DATA . '/fonts/Inter-Medium.ttf';
            $size = 60;
            while ($size > 30 && self::width($bold, $size, $title) > 870) { $size -= 2; }
            imagettftext($img, $size, 0, 70, 470 + (int)(($size - 40) * .3), $white, $bold, $title);
            if ($sub !== '') {
                $s2 = 24;
                while ($s2 > 16 && self::width($med, $s2, $sub) > 870) { $s2--; }
                imagettftext($img, $s2, 0, 72, 598, $soft, $med, $sub);
            }
            imagejpeg($img, $file, 86);
            imagedestroy($img);
        }
        header('Content-Type: image/jpeg');
        header('Cache-Control: public, max-age=604800');
        header('Content-Length: ' . filesize($file));
        readfile($file);
        exit;
    }

    private static function width(string $font, int $size, string $text): int
    {
        $b = imagettfbbox($size, 0, $font, $text);
        return (int)abs($b[2] - $b[0]);
    }

    private static function fallback(): never
    {
        header('Location: /og-image.jpg', true, 302);
        exit;
    }

    /** URL for a page's share image. */
    public static function url(string $title, string $sub = ''): string
    {
        return canon('/og?t=' . rawurlencode($title) . ($sub !== '' ? '&s=' . rawurlencode($sub) : ''));
    }
}
