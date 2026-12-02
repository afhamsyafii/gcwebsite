<?php

namespace App\Services\Branding;

use App\Services\Website\ProcessingFailure;
use Illuminate\Http\UploadedFile;
use InvalidArgumentException;

final class Images
{
    public const LIMITS = ['logo_path' => 2048, 'favicon_path' => 1024];

    public const LOGO_TYPES = ['jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'png' => 'image/png', 'gif' => 'image/gif'];

    private const PIXELS = 20000000;

    public function validate(UploadedFile $file, string $field, ?int $maxKilobytes = null): void
    {
        $limit = $maxKilobytes ?? self::LIMITS[$field] ?? 0;
        $ext = strtolower($file->getClientOriginalExtension());
        $types = self::LOGO_TYPES;
        if ($field === 'favicon_path') {
            unset($types['jpeg']);
            $types['ico'] = 'image/vnd.microsoft.icon';
        }
        if (! isset(self::LIMITS[$field], $types[$ext]) || ! $file->isValid() || $file->getSize() < 1 || $file->getSize() > $limit * 1024) {
            $this->invalid();
        }
        $data = @file_get_contents($file->getRealPath(), false, null, 0, $limit * 1024 + 1);
        if ($data === false) {
            throw new ProcessingFailure('Branding source could not be read.');
        }
        if (strlen($data) > $limit * 1024 || strlen($data) !== $file->getSize()) {
            $this->invalid();
        }
        if ($ext === 'ico') {
            if (! in_array((new \finfo(FILEINFO_MIME_TYPE))->buffer($data), ['image/vnd.microsoft.icon', 'image/x-icon'], true)) {
                $this->invalid();
            }
            $this->requireDecoder();
            $this->ico($data);

            return;
        }
        $this->validateLogoBytes($data, $ext, $limit);
    }

    public function validateLogoBytes(string $data, string $ext, int $maxKilobytes): string
    {
        $type = self::LOGO_TYPES[$ext] ?? null;
        if (! $type || strlen($data) > $maxKilobytes * 1024 || (new \finfo(FILEINFO_MIME_TYPE))->buffer($data) !== $type) {
            $this->invalid();
        }

        $this->requireDecoder();
        $this->raster($data, $ext);

        return $type;
    }

    private function requireDecoder(): void
    {
        if (! function_exists('imagecreatefromstring')) {
            throw new ProcessingFailure('Branding image decoder is unavailable.');
        }
    }

    private function invalid(): never
    {
        throw new InvalidArgumentException('Use a complete permitted branding image within the stated limits.');
    }

    private function decode(string $data): void
    {
        $warning = false;
        set_error_handler(function () use (&$warning) {
            $warning = true;

            return true;
        });
        try {
            $image = imagecreatefromstring($data);
        } catch (\Throwable) {
            $image = false;
            $warning = true;
        } finally {
            restore_error_handler();
        }
        if ($warning || ! $image instanceof \GdImage) {
            $this->invalid();
        }
        unset($image);
    }

    private function raster(string $data, string $ext): array
    {
        $size = @getimagesizefromstring($data);
        if (! $size || $size[0] < 1 || $size[1] < 1 || $size[0] > 6000 || $size[1] > 6000 || $size[0] * $size[1] > self::PIXELS) {
            $this->invalid();
        }
        if ($ext === 'png') {
            $this->png($data);
            $this->decode($data);
        } elseif ($ext === 'gif') {
            $this->gif($data, $size[0] * $size[1]);
        } else {
            if (! str_starts_with($data, "\xff\xd8") || ! str_ends_with($data, "\xff\xd9")) {
                $this->invalid();
            }
            $this->decode($data);
        }

        return [$size[0], $size[1]];
    }

    private function png(string $data): void
    {
        if (! str_starts_with($data, "\x89PNG\r\n\x1a\n")) {
            $this->invalid();
        }
        $p = 8;
        $count = 0;
        $length = strlen($data);
        while ($p < $length) {
            if (++$count > 4096 || $p + 12 > $length) {
                $this->invalid();
            }
            $n = unpack('N', substr($data, $p, 4))[1];
            $type = substr($data, $p + 4, 4);
            if ($n > $length - $p - 12 || ($count === 1 && ($type !== 'IHDR' || $n !== 13))) {
                $this->invalid();
            }
            if (! hash_equals(bin2hex(substr($data, $p + 8 + $n, 4)), hash('crc32b', substr($data, $p + 4, $n + 4)))) {
                $this->invalid();
            }
            $p += $n + 12;
            if ($type === 'IEND') {
                if ($n !== 0 || $p !== $length) {
                    $this->invalid();
                }

                return;
            }
        }
        $this->invalid();
    }

    private function blocks(string $data, int &$p): void
    {
        $length = strlen($data);
        do {
            if ($p >= $length) {
                $this->invalid();
            }
            $n = ord($data[$p++]);
            if ($n > $length - $p) {
                $this->invalid();
            }
            $p += $n;
        } while ($n !== 0);
    }

    private function gif(string $data, int $pixels): void
    {
        if (! in_array(substr($data, 0, 6), ['GIF87a', 'GIF89a'], true) || strlen($data) < 14) {
            $this->invalid();
        }
        $p = 13 + ((ord($data[10]) & 0x80) ? 3 * (1 << ((ord($data[10]) & 7) + 1)) : 0);
        $prefix = substr($data, 0, $p);
        $frames = 0;
        $length = strlen($data);
        $canvas = unpack('vwidth/vheight', substr($data, 6, 4));
        while ($p < $length) {
            $marker = ord($data[$p++]);
            if ($marker === 0x3B) {
                if ($p !== $length || $frames === 0) {
                    $this->invalid();
                }

                return;
            }
            if ($marker === 0x21) {
                if ($p + 1 >= $length) {
                    $this->invalid();
                }
                $label = ord($data[$p++]);
                if (! in_array($label, [0xF9, 0xFE, 0xFF, 0x01], true) || ($label === 0xF9 && (ord($data[$p]) !== 4 || $p + 6 > $length || ord($data[$p + 5]) !== 0)) || ($label === 0xFF && ord($data[$p]) !== 11) || ($label === 0x01 && ord($data[$p]) !== 12)) {
                    $this->invalid();
                }
                $this->blocks($data, $p);

                continue;
            }
            if ($marker !== 0x2C || $p + 9 > $length || ++$frames > 64 || $frames * $pixels > self::PIXELS) {
                $this->invalid();
            }
            $start = $p - 1;
            $d = unpack('vleft/vtop/vwidth/vheight/Cflags', substr($data, $p, 9));
            $p += 9;
            if (! $d['width'] || ! $d['height'] || $canvas['width'] < $d['left'] + $d['width'] || $canvas['height'] < $d['top'] + $d['height']) {
                $this->invalid();
            }
            if ($d['flags'] & 0x80) {
                $p += 3 * (1 << (($d['flags'] & 7) + 1));
            }
            if ($p >= $length || ord($data[$p]) < 2 || ord($data[$p]) > 8) {
                $this->invalid();
            }
            $p++;
            $this->blocks($data, $p);
            // Decode every frame without executing extensions or rewriting uploaded bytes.
            $this->decode($prefix.substr($data, $start, $p - $start)."\x3b");
        }
        $this->invalid();
    }

    private function ico(string $data): void
    {
        $length = strlen($data);
        if ($length < 22) {
            $this->invalid();
        }
        $head = unpack('vreserved/vtype/vcount', substr($data, 0, 6));
        if ($head['reserved'] !== 0 || $head['type'] !== 1 || $head['count'] < 1 || $head['count'] > 64 || 6 + $head['count'] * 16 > $length) {
            $this->invalid();
        }
        $ranges = [];
        $directoryEnd = 6 + $head['count'] * 16;
        for ($i = 0; $i < $head['count']; $i++) {
            $e = unpack('Cwidth/Cheight/Ccolors/Creserved/vplanes/vbits/Vsize/Voffset', substr($data, 6 + $i * 16, 16));
            $w = $e['width'] ?: 256;
            $h = $e['height'] ?: 256;
            if ($e['reserved'] !== 0 || ! in_array($e['planes'], [0, 1], true) || ! in_array($e['bits'], [0, 1, 4, 8, 16, 24, 32], true) || $e['size'] < 1 || $e['offset'] < $directoryEnd || $e['offset'] > $length || $e['size'] > $length - $e['offset']) {
                $this->invalid();
            }
            $payload = substr($data, $e['offset'], $e['size']);
            if (str_starts_with($payload, "\x89PNG\r\n\x1a\n")) {
                $dimensions = @getimagesizefromstring($payload);
                if (! $dimensions || $dimensions[0] !== $w || $dimensions[1] !== $h) {
                    $this->invalid();
                }
                if ($this->raster($payload, 'png') !== [$w, $h]) {
                    $this->invalid();
                }
            } else {
                $this->dib($payload, $w, $h, $e['bits']);
            }
            $ranges[] = [$e['offset'], $e['offset'] + $e['size']];
        }
        sort($ranges);
        $p = $directoryEnd;
        foreach ($ranges as [$start,$end]) {
            if ($start < $p || trim(substr($data, $p, $start - $p), "\0") !== '') {
                $this->invalid();
            } $p = $end;
        }
        if (trim(substr($data, $p), "\0") !== '') {
            $this->invalid();
        }
    }

    private function dib(string $data, int $w, int $h, int $entryBits): void
    {
        // Standard uncompressed Windows BITMAPINFOHEADER icons. Exotic/compressed
        // DIB variants must be exported as a standard DIB or PNG-backed ICO.
        if (strlen($data) < 40) {
            $this->invalid();
        }
        $b = unpack('Vheader/Vwidth/Vheight/vplanes/vbits/Vcompression/Vsize/Vx/Vy/Vcolors/Vimportant', substr($data, 0, 40));
        if ($b['header'] !== 40 || $b['width'] !== $w || $b['height'] !== 2 * $h || $b['planes'] !== 1 || ! in_array($b['bits'], [1, 4, 8, 16, 24, 32], true) || ($entryBits && $entryBits !== $b['bits']) || $b['compression'] !== 0) {
            $this->invalid();
        }
        $colors = $b['bits'] <= 8 ? ($b['colors'] ?: 1 << $b['bits']) : 0;
        if (($b['bits'] <= 8 && $colors > (1 << $b['bits'])) || ($b['bits'] > 8 && $b['colors'] !== 0)) {
            $this->invalid();
        }
        $offset = 40 + $colors * 4;
        $xor = (int) (ceil($w * $b['bits'] / 32) * 4 * $h);
        $mask = (int) (ceil($w / 32) * 4 * $h);
        $expected = $offset + $xor;
        if (! in_array(strlen($data), $b['bits'] === 32 ? [$expected, $expected + $mask] : [$expected + $mask], true) || ! in_array($b['size'], [0, $xor, $xor + $mask], true)) {
            $this->invalid();
        }
        $bitmap = substr($data, 0, $expected);
        $bitmap = substr_replace($bitmap, pack('V', $h), 8, 4);
        $bitmap = substr_replace($bitmap, pack('V', $xor), 20, 4);
        $this->decode('BM'.pack('VvvV', 14 + strlen($bitmap), 0, 0, 14 + $offset).$bitmap);
    }
}
