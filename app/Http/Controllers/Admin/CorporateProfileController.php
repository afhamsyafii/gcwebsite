<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CorporateProfile;
use App\Security\Rbac;
use App\Services\Corporate\Media;
use App\Services\Website\Administration;
use App\Services\Website\ProcessingFailure;
use App\Services\Website\PublicImageUploads;
use App\Support\CmsHtml;
use App\Support\ServiceIcon;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

final class CorporateProfileController extends Controller
{
    private const IMAGE = 'nullable|image|mimes:jpeg,png,jpg|extensions:jpeg,png,jpg|max:2048';

    public function index()
    {
        return view('admin.corporate-profile.index', ['profile' => CorporateProfile::current()]);
    }

    public function update(Request $request, CmsHtml $html, PublicImageUploads $uploads)
    {
        $rules = [
            '_version' => 'required|string|size:64',
            'hero_eyebrow' => 'nullable|string|max:120',
            'hero_heading' => 'nullable|string|max:180',
            'hero_description' => 'nullable|string|max:700',
            'introduction_heading' => 'nullable|string|max:180',
            'introduction_content' => 'nullable|string|max:8000',
            'vision' => 'nullable|string|max:1200',
            'mission' => 'nullable|string|max:1200',
            'show_video' => 'nullable|boolean',
            'video_captions' => 'nullable|string|max:32000',
            'video_transcript' => 'nullable|string|max:12000',
            'values' => 'nullable|array|max:16',
            'values.*' => 'required|array:id,title,description,icon,sort_order,is_active,remove',
            'values.*.id' => 'nullable|uuid|distinct',
            'values.*.title' => 'required|string|max:120',
            'values.*.description' => 'required|string|max:600',
            'values.*.icon' => ['bail', 'nullable', 'string', 'max:100', function ($attribute, $value, $fail) {
                if (! ServiceIcon::normalize($value)) {
                    $fail('Use an installed Bootstrap icon class.');
                }
            }],
            'values.*.sort_order' => 'nullable|integer|min:0|max:10000',
            'values.*.is_active' => 'nullable|boolean',
            'values.*.remove' => 'nullable|boolean',
            'milestones' => 'nullable|array|max:40',
            'milestones.*' => 'required|array:id,date,title,description,sort_order,is_active,remove,image,image_alt,remove_image',
            'milestones.*.id' => 'nullable|uuid|distinct',
            'milestones.*.date' => ['bail', 'required', 'string', 'max:10', function ($attribute, $value, $fail) {
                if (! Media::verifiedDate($value)) {
                    $fail('Enter a verified date as YYYY, YYYY-MM or YYYY-MM-DD.');
                }
            }],
            'milestones.*.title' => 'required|string|max:120',
            'milestones.*.description' => 'required|string|max:700',
            'milestones.*.sort_order' => 'nullable|integer|min:0|max:10000',
            'milestones.*.is_active' => 'nullable|boolean',
            'milestones.*.remove' => 'nullable|boolean',
            'milestones.*.image' => self::IMAGE,
            'milestones.*.image_alt' => 'required_with:milestones.*.image|nullable|string|max:180',
            'milestones.*.remove_image' => 'nullable|boolean',
        ];
        foreach (CorporateProfile::IMAGE_FIELDS as $image) {
            $rules[$image.'_image'] = self::IMAGE;
            $rules[$image.'_image_alt'] = 'required_with:'.$image.'_image|nullable|string|max:180';
            $rules['remove_'.$image.'_image'] = 'nullable|boolean';
        }
        $data = $request->validate($rules);
        foreach (['values', 'milestones'] as $section) {
            if (array_filter(array_keys($data[$section] ?? []), fn ($key) => ! is_int($key) || $key < 0 || $key > 10000)) {
                throw ValidationException::withMessages([$section => 'Use the profile editor to add or reorder entries.']);
            }
        }
        $captions = $data['video_captions'] ?? null;
        if ((! empty($data['show_video']) || $captions !== null) && ! Media::captions($captions)) {
            throw ValidationException::withMessages(['video_captions' => 'Provide valid plain-text WebVTT cues to publish the corporate film.']);
        }

        $files = [];
        foreach (CorporateProfile::IMAGE_FIELDS as $image) {
            if ($file = $request->file($image.'_image')) {
                $files[$image.'_image'] = $file;
            }
        }
        foreach ($data['milestones'] ?? [] as $key => $row) {
            if (empty($row['remove']) && ! empty($row['image'])) {
                $files['milestones.'.$key.'.image'] = $row['image'];
            }
        }

        $prepared = [];
        try {
            $prepared = $uploads->prepare($files, array_fill_keys(array_keys($files), 'corporate_images'));
            Rbac::mutate(function () use ($request, $data, $prepared, $html) {
                $actor = Administration::actor($request->user(), (string) $request->session()->get('auth_version'), 'corporate_profile.update');
                $profile = CorporateProfile::lockForUpdate()->find(CorporateProfile::KEY) ?? new CorporateProfile;
                abort_unless(hash_equals(Administration::version($profile), $data['_version']), 409, 'Corporate profile changed. Reload before saving.');

                $profile->profile_key = CorporateProfile::KEY;
                foreach (['hero_eyebrow', 'hero_heading', 'hero_description', 'introduction_heading', 'vision', 'mission', 'video_captions', 'video_transcript'] as $field) {
                    $profile->$field = $data[$field] ?? null;
                }
                $profile->introduction_content = $html->cleanProfile($data['introduction_content'] ?? null);
                $profile->show_video = (bool) ($data['show_video'] ?? false);
                foreach (CorporateProfile::IMAGE_FIELDS as $image) {
                    $path = $image.'_image_path';
                    $alt = $image.'_image_alt';
                    $profile->$path = $prepared[$image.'_image'] ?? (! empty($data['remove_'.$image.'_image']) ? null : $profile->$path);
                    $profile->$alt = $data[$alt] ?? null;
                    if ($profile->$path && ! $profile->$alt) {
                        throw ValidationException::withMessages([$alt => 'Describe the retained image or remove it.']);
                    }
                }
                $profile->values = $this->rows('values', $data['values'] ?? [], $profile->values ?? [], $prepared);
                $profile->milestones = $this->rows('milestones', $data['milestones'] ?? [], $profile->milestones ?? [], $prepared);
                $profile->save();
                Rbac::audit('corporate_profile.updated', 'corporate-profile', [
                    'values' => count($profile->values),
                    'milestones' => count($profile->milestones),
                ], $actor->id);
            });
        } catch (\Throwable $error) {
            $uploads->discard($prepared);
            if ($error instanceof QueryException || $error instanceof ProcessingFailure) {
                return response()->json(['message' => 'The corporate profile could not be saved. Existing content and media were retained.'], 503);
            }
            throw $error;
        }

        return redirect()->route('corporate-profile.index')->with('success', 'Corporate profile saved. Public content was updated.');
    }

    private function rows(string $section, array $incoming, array $previous, array $prepared): array
    {
        $old = array_column($previous, null, 'id');
        $output = [];
        foreach ($incoming as $key => $row) {
            $id = $row['id'] ?? null;
            if ($id !== null && ! isset($old[$id])) {
                throw ValidationException::withMessages([$section.'.'.$key.'.id' => 'This entry is no longer part of the corporate profile.']);
            }
            if (! empty($row['remove'])) {
                continue;
            }

            $entry = Arr::only($row, ['title', 'description', 'date']);
            $entry['id'] = $id ?? (string) Str::uuid();
            $entry['sort_order'] = (int) ($row['sort_order'] ?? 0);
            $entry['is_active'] = (bool) ($row['is_active'] ?? false);
            if ($section === 'values') {
                $entry['icon'] = ServiceIcon::normalize($row['icon'] ?? null);
            } else {
                $entry['image_path'] = $prepared[$section.'.'.$key.'.image'] ?? (! empty($row['remove_image']) ? null : ($old[$id]['image_path'] ?? null));
                $entry['image_alt'] = $row['image_alt'] ?? null;
                if ($entry['image_path'] && ! $entry['image_alt']) {
                    throw ValidationException::withMessages([$section.'.'.$key.'.image_alt' => 'Describe the retained image or remove it.']);
                }
            }
            $output[] = $entry;
        }

        return $output;
    }
}
