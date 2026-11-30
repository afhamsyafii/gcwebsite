<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Models\Accomplishment;
use App\Models\CompanyDetails;
use App\Models\CorporateProfile;
use App\Models\Employee;
use App\Models\Institution;
use App\Models\Partner;
use App\Services\Corporate\Media;
use App\Support\CmsHtml;
use App\Support\PublicImages;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\Cursor;
use Illuminate\Pagination\CursorPaginator;

final class AboutController extends Controller
{
    public function index(CmsHtml $html)
    {
        return view('frontend.about', $this->content($html));
    }

    public function preview(CmsHtml $html)
    {
        return response()->view('frontend.about', $this->content($html, true), 200, [
            'Cache-Control' => 'private, no-store',
            'X-Robots-Tag' => 'noindex, nofollow',
        ]);
    }

    public function captions()
    {
        $profile = CorporateProfile::current();
        $captions = $profile->show_video ? Media::captions($profile->video_captions) : null;
        abort_unless($captions !== null, 404);

        return response($captions, 200, [
            'Content-Type' => 'text/vtt; charset=UTF-8',
            'X-Content-Type-Options' => 'nosniff',
            'X-Robots-Tag' => 'noindex, nofollow',
        ]);
    }

    private function content(CmsHtml $html, bool $preview = false): array
    {
        $company = CompanyDetails::orderBy('id')->first() ?? new CompanyDetails(['brand_name' => 'Gold-Cheers']);
        $profile = CorporateProfile::current();
        $images = [];
        foreach (CorporateProfile::IMAGE_FIELDS as $field) {
            $images[$field] = PublicImages::availableUrl($profile->{$field.'_image_path'});
        }
        $values = collect($profile->values)->where('is_active', true)->sortBy([['sort_order', 'asc'], ['id', 'asc']]);
        $milestones = collect($profile->milestones)->where('is_active', true)->sortBy([['date', 'asc'], ['sort_order', 'asc'], ['id', 'asc']]);
        $business = $this->partners(Partner::select('id', 'partner_name as name', 'file_path'), 'business');
        $education = $this->partners(Institution::select('id', 'institution_name as name', 'file_path'), 'education');
        $business->appends('education_partners', $education->cursor()?->encode());
        $education->appends('business_partners', $business->cursor()?->encode());

        return [
            'preview' => $preview,
            'company' => $company,
            'profile' => $profile,
            'images' => $images,
            'introduction' => $html->cleanProfile($profile->introduction_content),
            'values' => $values,
            'milestones' => $milestones,
            'awards' => Accomplishment::where('is_active', true)->orderBy('sort_order')->orderBy('id')->limit(24)->get(),
            'partnerGroups' => [
                'business' => ['Business Partners', $business],
                'education' => ['Education and Institutional Partners', $education],
            ],
            'people' => Employee::where('is_public', true)->orderBy('sort_order')->orderBy('id')->limit(60)->get([
                'id', 'employee_name', 'employee_designation', 'bio', 'file_path', 'is_leadership', 'employee_linkedln', 'publish_linkedin',
            ]),
            'showVideo' => $profile->show_video && Media::captions($profile->video_captions) !== null && is_file(public_path(Media::VIDEO)),
            'filmRequested' => request()->query('corporate_film') === '1',
        ];
    }

    private function partners(Builder $query, string $group): CursorPaginator
    {
        $parameter = $group.'_partners';
        $encoded = request()->query($parameter);
        $cursor = null;
        if ($encoded !== null) {
            abort_unless(is_string($encoded) && preg_match('/^[A-Za-z0-9_-]{1,96}$/D', $encoded), 404);
            $data = json_decode(base64_decode(strtr($encoded, '-_', '+/'), true) ?: '', true);
            abort_unless(is_int($data['id'] ?? null) && $data['id'] > 0 && is_bool($data['_pointsToNextItems'] ?? null), 404);
            $cursor = new Cursor(['id' => $data['id']], $data['_pointsToNextItems']);
        }

        return $query->orderBy('id')->cursorPaginate(24, cursorName: $parameter, cursor: $cursor)
            ->fragment('about-'.$group.'-partners');
    }
}
