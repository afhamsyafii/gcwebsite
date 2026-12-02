<?php

namespace App\Support;

use App\Services\Branding\Images;
use App\Services\Clients\FileStorage;
use App\Services\Website\OrganisationLogoFiles;

final class AdminUploadPolicy
{
    private const RASTER_LIMIT = 'Maximum 6,000 px per side and 20 megapixels.';

    private const PUBLIC_REPLACEMENT = 'Stored publicly. Leave empty when editing to keep the current file.';

    public static function get(string $policy): array
    {
        $raster = self::RASTER_LIMIT;
        $public = self::PUBLIC_REPLACEMENT;
        $jpg = 'JPG, JPEG, PNG';
        $gif = $jpg.', GIF';
        $webp = $jpg.', WebP';
        $docs = 'PDF, DOC, DOCX';
        $private = 'Private to authorised staff. Leave empty to keep the current document.';
        $docx = 'DOCX is limited to 300 archive entries and 20 MB expanded, with no executable or unsafe entries.';
        $knowledge = 'Stored privately and served only when eligible for public access.';
        [$formats, $kilobytes, $hint] = match ($policy) {
            'client' => [$jpg, FileStorage::MAX_KB, "Recommended 600 × 300 px (2:1), with transparency where appropriate. Keep the logo’s proportions. $raster Stored privately and served publicly only while published. Leave empty when editing to keep the current logo."],
            'organisation-logo' => [$gif, OrganisationLogoFiles::MAX_KB, "Recommended 600 × 300 px (2:1). Keep the logo’s proportions. $raster Approved logos are stored publicly. Leave empty when editing to keep the current logo."],
            'company-logo' => [$gif, Images::LIMITS['logo_path'], "Recommended 600 × 200 px (3:1). $raster $public"],
            'favicon' => ['ICO, PNG, JPG, GIF', Images::LIMITS['favicon_path'], "Recommended 64 × 64 px (1:1). $raster For a standard ICO, use up to 64 validated PNG or uncompressed DIB frames, each at most 256 × 256 px. $public"],
            'product' => [$gif, 2048, "Recommended 512 × 512 px (1:1). $raster $public"],
            'service' => [$gif, 2048, "Recommended 1600 × 1000 px (8:5). $raster $public"],
            'insight' => [$gif, 2048, "Recommended 1600 × 900 px (16:9). $public"],
            'employee' => [$gif, 2048, "Recommended 800 × 1000 px (4:5). $raster $public"],
            'staff' => ["$gif, WebP", 2048, 'Recommended 512 × 512 px (1:1). Stored on the public disk and displayed in staff screens. Leave empty to keep the current photo.'],
            'accomplishment' => [$jpg, 4096, "Recommended 1200 × 900 px (4:3). $raster $public"],
            'corporate-hero' => [$jpg, 2048, "Recommended 1920 × 1080 px (16:9). $raster $public"],
            'corporate-intro' => [$jpg, 2048, "Recommended 1200 × 900 px (4:3). $raster $public"],
            'corporate-team' => [$jpg, 2048, "Recommended 1600 × 900 px (16:9). $raster $public"],
            'corporate-careers' => [$jpg, 2048, "Recommended 1600 × 1000 px (8:5). $raster $public"],
            'corporate-milestone' => [$jpg, 2048, "Recommended 1080 × 648 px (5:3). $raster $public"],
            'resume' => [$docs, 4096, "$docx $private"],
            'supporting-document' => ["$docs, $jpg", 4096, "$docx For images, $raster $private"],
            'knowledge-category', 'knowledge-featured' => [$webp, 5120, "Recommended 1600 × 900 px (16:9). $raster $knowledge Leave empty to keep the current image. Replaced featured images remain as attachments."],
            'knowledge-attachments' => ["$webp, PDF, TXT", 10240, "Choose up to five files per submission, 30 MB combined. Maximum 5 MB per image and 10 MB per document. Image limits are 6,000 px per side and 20 megapixels. $knowledge Uploads are added to existing attachments."],
            'page-html' => ['HTML, HTM', config('custom-pages.max_html_bytes') / 1024, 'Use UTF-8 and include supported styles and scripts. Stored privately and served through the page renderer subject to publication. Leave empty to keep the current file of this type.'],
            'page-zip' => ['ZIP', config('custom-pages.max_archive_bytes') / 1024, sprintf(
                'Up to %s MB expanded, %s entries and %s MB per file. Maximum expansion ratio per entry %s:1. Include index.html at the root or inside one wrapper folder. Stored privately and served through the page renderer subject to publication. Leave empty to keep the current package.',
                config('custom-pages.max_expanded_bytes') / 1048576,
                number_format(config('custom-pages.max_entries')),
                config('custom-pages.max_file_bytes') / 1048576,
                config('custom-pages.max_ratio'),
            )],
        };

        return [
            'accept' => implode(',', array_map(fn (string $ext) => '.'.strtolower($ext), explode(', ', $formats))),
            'hint' => $policy === 'knowledge-attachments' ? "$formats. $hint" : sprintf('%s. Maximum %s MB. %s', $formats, $kilobytes / 1024, $hint),
        ];
    }
}
