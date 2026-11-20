<?php

namespace Tests\Support;

use Illuminate\Http\UploadedFile;

final class BrandingFixtures
{
    public static function bytes(string $type = 'png'): string
    {
        $im = imagecreatetruecolor(16, 16);
        $c = imagecolorallocate($im, 24, 75, 150);
        imagefill($im, 0, 0, $c);
        ob_start();
        match ($type) {
            'png' => imagepng($im),'jpg' => imagejpeg($im),'gif' => imagegif($im)
        };
        $data = ob_get_clean();
        unset($im);

        return $data;
    }

    public static function ico(string $kind = 'png'): string
    {
        if ($kind === 'png') {
            $data = self::bytes();
        } else {
            $xor = str_repeat("\x10\x40\x90\xff", 16 * 16);
            $mask = str_repeat("\0", 4 * 16);
            $data = pack('VVVvvVVVVVV', 40, 16, 32, 1, 32, 0, strlen($xor), 0, 0, 0, 0).$xor.$mask;
        }

        return pack('vvv', 0, 1, 1).pack('CCCCvvVV', 16, 16, 0, 0, 1, 32, strlen($data), 22).$data;
    }

    public static function upload(string $name = 'image.png', ?string $bytes = null): UploadedFile
    {
        return UploadedFile::fake()->createWithContent($name, $bytes ?? self::bytes());
    }
}
