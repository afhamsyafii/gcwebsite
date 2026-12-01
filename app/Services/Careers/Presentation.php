<?php

namespace App\Services\Careers;

use App\Models\Career;
use App\Models\CorporateProfile;
use App\Support\PublicImages;
use DOMDocument;
use DOMXPath;
use Illuminate\Support\Facades\Storage;

final class Presentation
{
    public function image(CorporateProfile $profile, string $field, ?string $exclude = null): ?array
    {
        $path = PublicImages::path($profile->{$field.'_image_path'});
        if ($path === null) {
            return null;
        }

        $url = asset('storage/'.implode('/', array_map('rawurlencode', explode('/', $path))));
        if ($url === $exclude) {
            return null;
        }

        $size = @getimagesize(Storage::disk('public')->path($path));
        if (! $size || ! in_array($size['mime'], ['image/jpeg', 'image/png', 'image/webp', 'image/avif', 'image/gif'], true)) {
            return null;
        }

        return ['url' => $url, 'width' => $size[0], 'height' => $size[1], 'alt' => $profile->{$field.'_image_alt'} ?? ''];
    }

    public function description(Career $career): string
    {
        $document = new DOMDocument;
        $document->loadHTML('<!doctype html><html><head><meta charset="utf-8"></head><body>'.$career->career_description.'</body></html>', LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING);
        $body = $document->getElementsByTagName('body')->item(0);
        $xpath = new DOMXPath($document);

        $previousLevel = 2;
        foreach ($xpath->query('.//*[self::h1 or self::h2 or self::h3 or self::h4 or self::h5 or self::h6]', $body) as $heading) {
            $level = min(max(3, (int) substr($heading->tagName, 1)), $previousLevel + 1);
            $previousLevel = $level;
            if ($heading->tagName !== 'h'.$level) {
                $replacement = $document->createElement('h'.$level);
                while ($heading->firstChild) {
                    $replacement->appendChild($heading->firstChild);
                }
                $heading->parentNode->replaceChild($replacement, $heading);
            }
        }

        foreach ($xpath->query('.//table | .//pre', $body) as $element) {
            $wrapper = $document->createElement('div');
            $wrapper->setAttribute('class', 'career-scroll-region');
            $wrapper->setAttribute('tabindex', '0');
            $wrapper->setAttribute('role', 'region');
            $wrapper->setAttribute('aria-label', $element->tagName === 'table' ? 'Scrollable table' : 'Scrollable code block');
            $element->parentNode->insertBefore($wrapper, $element);
            $wrapper->appendChild($element);
        }
        foreach ($xpath->query('.//img', $body) as $image) {
            $image->setAttribute('loading', 'lazy');
            $image->setAttribute('decoding', 'async');
        }

        $html = '';
        foreach ($body->childNodes as $node) {
            $html .= $document->saveHTML($node);
        }

        return trim($html);
    }
}
