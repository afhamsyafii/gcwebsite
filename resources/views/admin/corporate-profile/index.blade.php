@php
    $canUpdate = auth()->user()->can('corporate_profile.update');
    $scalar = fn ($value) => is_scalar($value) ? (string) $value : '';
    $fieldValue = fn ($name) => $scalar(old($name, $profile->$name));
@endphp
<x-admin-layout>
    <x-admin.page-heading description="Manage the editorial content on About Us.">
        <x-slot:title>Corporate Profile</x-slot:title>
        <a class="btn btn-outline-secondary" href="{{ route('corporate-profile.preview') }}">Preview saved profile</a>
    </x-admin.page-heading>
    <x-admin.feedback />
    <p class="alert alert-info">{{ $canUpdate ? 'Saving publishes these changes to About Us. The preview shows the last save.' : 'You can review the saved profile and its preview. An editor with the Corporate Profile update permission can publish changes.' }}</p>
    <form method="POST" action="{{ route('corporate-profile.update') }}" enctype="multipart/form-data" class="admin-editor-form">
        @csrf @method('PUT')
        <input type="hidden" name="_version" value="{{ $scalar(old('_version', \App\Services\Website\Administration::version($profile))) }}">
        <fieldset @disabled(!$canUpdate)>
            <legend class="visually-hidden">Corporate profile content</legend>
            <x-admin.form-section title="Introduction">
                <div class="row g-3">
                    @foreach(['hero_eyebrow' => ['Hero eyebrow', 120], 'hero_heading' => ['Hero heading', 180], 'hero_description' => ['Supporting description', 700], 'introduction_heading' => ['Company introduction heading', 180], 'introduction_content' => ['Corporate introduction', 8000]] as $name => [$label, $limit])
                        <div class="{{ $name === 'hero_eyebrow' || $name === 'introduction_heading' ? 'col-md-6' : 'col-12' }}">
                            <label class="form-label" for="{{ $name }}">{{ $label }}</label>
                            @if(in_array($name, ['hero_eyebrow', 'introduction_heading'], true))
                                <input id="{{ $name }}" name="{{ $name }}" class="form-control" maxlength="{{ $limit }}" value="{{ $fieldValue($name) }}">
                            @else
                                <textarea id="{{ $name }}" name="{{ $name }}" class="form-control" maxlength="{{ $limit }}" rows="{{ $name === 'introduction_content' ? 5 : 2 }}"
                                    @if($canUpdate && $name === 'introduction_content') data-admin-rich-text="fallback" @endif>{{ $fieldValue($name) }}</textarea>
                            @endif
                            @if($name === 'hero_heading')<p class="form-text">Use a second line to place emphasis on the final part of the heading.</p>@endif
                            <x-admin.field-error :name="$name" :id="$name" />
                        </div>
                    @endforeach
                </div>
            </x-admin.form-section>

            <x-admin.form-section title="Vision and mission" description="Add only approved corporate statements. Each empty panel is hidden on About Us.">
                <div class="row g-3">
                    @foreach(['vision' => 'Vision', 'mission' => 'Mission'] as $name => $label)
                        <div class="col-md-6">
                            <label class="form-label" for="{{ $name }}">{{ $label }}</label>
                            <textarea id="{{ $name }}" name="{{ $name }}" class="form-control" maxlength="1200" rows="4">{{ $fieldValue($name) }}</textarea>
                            <x-admin.field-error :name="$name" :id="$name" />
                        </div>
                    @endforeach
                </div>
            </x-admin.form-section>

            @foreach(['values' => ['Core values', 16, 'Use display order to sort public values. Lower numbers appear first.'], 'milestones' => ['Corporate milestones', 40, 'Enter verified years, months or exact dates. Display order breaks ties for entries with the same date.']] as $section => [$label, $limit, $help])
                @php
                    $entries = old($section, $profile->$section) ?? [];
                    $entries = is_array($entries) ? array_filter($entries, fn ($entry, $key) => is_array($entry) && is_int($key), ARRAY_FILTER_USE_BOTH) : [];
                @endphp
                <x-admin.form-section :title="$label" :description="$help">
                    <div data-profile-rows data-next="{{ $entries ? max(array_keys($entries)) + 1 : 0 }}" data-limit="{{ $limit }}">
                        <div class="d-grid gap-3" data-profile-list>
                            @foreach($entries as $key => $row)
                                @include('admin.corporate-profile.row')
                            @endforeach
                        </div>
                        @if($canUpdate)
                            <template data-profile-template>
                                @include('admin.corporate-profile.row', ['row' => [], 'key' => '__row__'])
                            </template>
                            <button class="btn btn-outline-secondary mt-3" type="button" data-profile-add hidden>Add {{ $section === 'values' ? 'value' : 'milestone' }}</button>
                            <p class="form-text mt-2" data-profile-limit hidden>Save removals before adding more entries.</p>
                            <noscript><p class="form-text">JavaScript is needed to add rows. You can still edit or remove saved rows.</p></noscript>
                        @endif
                    </div>
                </x-admin.form-section>
            @endforeach

            <x-admin.form-section title="Corporate media" description="Choose approved JPEG or PNG images within 2 MB. Describe each image for visitors using assistive technology. Removed and replaced files stay in storage for reviewed retirement.">
                <div class="row g-4">
                    @foreach(['hero' => 'Hero photograph', 'introduction' => 'Company photograph', 'team' => 'Team photograph', 'careers' => 'Careers photograph'] as $key => $label)
                        @php
                            $file = $key.'_image';
                            $alt = $file.'_alt';
                            $path = $file.'_path';
                        @endphp
                        <div class="col-lg-6">
                            <x-admin.image-input :id="$file" :name="$file" :label="$label" :policy="'corporate-'.($key === 'introduction' ? 'intro' : $key)" :current="\App\Support\PublicImages::availableUrl($profile->$path)" />
                            <label class="form-label mt-2" for="{{ $alt }}">Alternative text for {{ strtolower($label) }}</label>
                            <input class="form-control" id="{{ $alt }}" name="{{ $alt }}" maxlength="180" value="{{ $fieldValue($alt) }}">
                            <x-admin.field-error :name="$alt" :id="$alt" />
                            @if($profile->$path)
                                <div class="form-check mt-2">
                                    <input class="form-check-input" type="checkbox" id="remove_{{ $file }}" name="remove_{{ $file }}" value="1" @checked(old('remove_'.$file))>
                                    <label class="form-check-label" for="remove_{{ $file }}">Remove this image from About Us</label>
                                </div>
                            @endif
                        </div>
                    @endforeach
                    <div class="col-12">
                        <input type="hidden" name="show_video" value="0">
                        <div class="form-check">
                            <input class="form-check-input" id="show_video" type="checkbox" name="show_video" value="1" @checked(old('show_video', $profile->show_video))>
                            <label class="form-check-label" for="show_video">Show the existing corporate film</label>
                        </div>
                        <p class="form-text">The film opens from the Company photograph under Who we are. The existing company signage is used when no photograph is available. Supply verified Malay captions covering speech and meaningful sound before enabling the film.</p>
                        <label class="form-label" for="video_captions">Malay captions in WebVTT format</label>
                        <textarea class="form-control font-monospace" id="video_captions" name="video_captions" maxlength="32000" rows="5" placeholder="00:00:00.000 --> 00:00:02.000">{{ $fieldValue('video_captions') }}</textarea>
                        <x-admin.field-error name="video_captions" id="video_captions" />
                        <label class="form-label mt-2" for="video_transcript">Transcript (optional)</label>
                        <textarea class="form-control" id="video_transcript" name="video_transcript" maxlength="12000" rows="3">{{ $fieldValue('video_transcript') }}</textarea>
                    </div>
                </div>
            </x-admin.form-section>
        </fieldset>

        <x-admin.form-section title="Related records">
            <p class="mb-2">Recognition, partnership logos and employee profiles use their existing administration modules.</p>
            <div class="d-flex flex-wrap gap-3">
                @can('accomplishments.view')<a href="{{ route('accomplishments.index') }}">Accomplishments</a>@endcan
                @can('partners.view')<a href="{{ route('partners.index') }}">Partners</a>@endcan
                @can('institutions.view')<a href="{{ route('institutions.index') }}">Institutions</a>@endcan
                @can('employees.view')<a href="{{ route('employees.index') }}">Employees</a>@endcan
            </div>
        </x-admin.form-section>
        @if($canUpdate)
            <div class="admin-form-actions"><button type="submit" class="btn btn-primary">Save and publish profile</button></div>
        @endif
    </form>
    @if($canUpdate)@vite('resources/js/corporate-profile.js')@endif
</x-admin-layout>
