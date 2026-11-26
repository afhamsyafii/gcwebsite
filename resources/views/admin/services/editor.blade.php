<x-admin-layout>
    @push('admin-scripts')
        @vite('resources/js/service-editor.js')
    @endpush

    @php
        $oldText = static function ($field, $fallback = '') {
            $value = old($field, $fallback);
            return is_scalar($value) ? (string) $value : '';
        };
        $selectedFaqs = collect(old('landing_content') ? old('faq_ids', []) : $linkedFaqIds)
            ->filter(fn ($id) => is_scalar($id))->map(fn ($id) => (int) $id)->all();
    @endphp
    <x-admin.page-heading>
        <x-slot:title>{{ $service->exists ? 'Edit Service' : 'Create Service' }}</x-slot:title>
    </x-admin.page-heading>
    <x-admin.feedback/>

    <form class="admin-editor-form" method="post" enctype="multipart/form-data"
        action="{{ $service->exists ? route('services.update', $service) : route('services.store') }}">
        @csrf
        @if($service->exists)
            @method('PATCH')
            <input type="hidden" name="_version" value="{{ $oldText('_version', $version) }}">
        @endif
        <input type="hidden" name="landing_content" value="1">

        <x-admin.form-section title="General Information">
            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label" for="service_title">Service's Title</label>
                    <input class="form-control" id="service_title" name="service_title" maxlength="255" required
                        value="{{ $oldText('service_title', $service->service_title) }}" @error('service_title') aria-invalid="true" aria-describedby="service_title-error" @enderror>
                    <x-admin.field-error name="service_title" id="service_title"/>
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="public_url">Public URL</label>
                    <output class="form-control text-break" id="public_url">{{ $service->exists ? route('services.show', $service->service_slug, false) : 'Generated when the service is saved' }}</output>
                    @if($service->exists)
                        <a href="{{ route('services.show', $service->service_slug) }}" class="small d-inline-block mt-1">View public service</a>
                    @endif
                </div>
                <div class="col-12">
                    <label class="form-label" for="service_desc">Short description</label>
                    <input class="form-control" id="service_desc" name="service_desc" maxlength="255" required
                        value="{{ $oldText('service_desc', $service->service_desc) }}" @error('service_desc') aria-invalid="true" aria-describedby="service_desc-error" @enderror>
                    <x-admin.field-error name="service_desc" id="service_desc"/>
                </div>
                <div class="col-md-7">
                    <label class="form-label" for="hero_tagline">Hero tagline <span class="text-body-secondary fw-normal">(optional)</span></label>
                    <input class="form-control" id="hero_tagline" name="hero_tagline" maxlength="160" value="{{ $oldText('hero_tagline', $service->hero_tagline) }}"
                        @error('hero_tagline') aria-invalid="true" aria-describedby="hero_tagline-error" @enderror>
                    <x-admin.field-error name="hero_tagline" id="hero_tagline"/>
                </div>
                <div class="col-md-5">
                    <label class="form-label" for="service_icon">Service Icon</label>
                    <input class="form-control" id="service_icon" name="service_icon" type="text" maxlength="255"
                        value="{{ $oldText('service_icon', $service->service_icon) }}" placeholder="bi bi-briefcase"
                        aria-describedby="service-icon-help{{ $errors->has('service_icon') ? ' service_icon-error' : '' }}"
                        @error('service_icon') aria-invalid="true" @enderror>
                    <p class="form-text" id="service-icon-help">Use a Bootstrap icon class. Leave blank for the briefcase icon.</p>
                    <x-admin.field-error name="service_icon" id="service_icon"/>
                </div>
                <div class="col-12">
                    <x-admin.image-input id="file_path" name="file_path" label="Cover photo" accept=".jpg,.jpeg,.png,.gif"
                        help="Use a JPG, PNG or GIF up to 2 MB. The photo appears on the catalogue card and on the service page."
                        :current="\App\Support\PublicImages::availableUrl($service->file_path)"/>
                </div>
            </div>
        </x-admin.form-section>

        <x-admin.form-section title="Service Content">
            <label class="form-label" for="content">Service overview</label>
            <p class="form-text" id="content-help">Describe the service and what a customer should know before getting in touch.</p>
            <textarea data-service-overview data-admin-rich-text="fallback" id="content" name="service_content" class="form-control" rows="12" required
                aria-describedby="content-help{{ $errors->has('service_content') ? ' content-error' : '' }}"
                @error('service_content') aria-invalid="true" @enderror>{{ app(\App\Support\CmsHtml::class)->clean($oldText('service_content', $service->service_content)) }}</textarea>
            <x-admin.field-error name="service_content" id="content"/>
        </x-admin.form-section>

        @foreach(\App\Models\ServiceSection::KINDS as $kind => $sectionLabel)
            @php
                $rows = old('landing_content')
                    ? old('sections.'.$kind, [])
                    : old('sections.'.$kind, $sections->get($kind, collect())->toArray());
                $rows = is_array($rows) ? array_slice(array_values(array_filter($rows, 'is_array')), 0, 20) : [];
                $rowLabel = ['capability' => 'capability', 'benefit' => 'benefit', 'process' => 'step'][$kind];
            @endphp
            <x-admin.form-section :title="$sectionLabel">
                <div data-service-section="{{ $kind }}" data-row-label="{{ ucfirst($rowLabel) }}">
                    <p class="text-body-secondary" data-section-empty @if($rows) hidden @endif>No {{ strtolower($sectionLabel) }} configured. This content is optional.</p>
                    <div class="d-grid gap-3" data-section-list>
                        @foreach($rows as $position => $row)
                            @include('admin.services.section-row', ['template' => false])
                        @endforeach
                    </div>
                    <template>@include('admin.services.section-row', ['template' => true, 'row' => [], 'position' => 0])</template>
                    <button class="btn btn-sm btn-outline-primary mt-3" type="button" data-section-add hidden>Add {{ $rowLabel }}</button>
                    <p class="small text-body-secondary mt-2 mb-0" role="status" data-section-status></p>
                    @error('sections.'.$kind)<p class="admin-field-error">{{ $message }}</p>@enderror
                    <noscript><p class="text-body-secondary">Enable JavaScript to add, remove or reorder rows.</p></noscript>
                </div>
            </x-admin.form-section>
        @endforeach

        <x-admin.form-section title="Related FAQs" description="Select up to 20 published FAQs from the Knowledge Center. Questions and answers are managed there.">
            @error('faq_ids')<p class="admin-field-error">{{ $message }}</p>@enderror
            @if($eligibleFaqs->isEmpty() && $unavailableFaqIds->isEmpty())
                <p class="text-body-secondary mb-0">No FAQs are available to link.</p>
            @endif
            @foreach($eligibleFaqs as $faq)
                <div class="form-check">
                    @if($service->exists && $faq->service_id === $service->id && ! $linkedFaqIds->contains($faq->id))
                        <span class="d-block">{{ $faq->question }} <span class="small text-body-secondary">(linked in the Knowledge Center)</span></span>
                    @else
                        <input class="form-check-input" type="checkbox" id="service-faq-{{ $faq->id }}" name="faq_ids[]" value="{{ $faq->id }}" @checked(in_array($faq->id, $selectedFaqs, true))>
                        <label class="form-check-label" for="service-faq-{{ $faq->id }}">{{ $faq->question }}</label>
                    @endif
                </div>
            @endforeach
            @foreach($unavailableFaqIds as $id)
                <div class="form-check">
                    <input class="form-check-input" type="checkbox" id="service-faq-{{ $id }}" name="faq_ids[]" value="{{ $id }}" @checked(in_array($id, $selectedFaqs, true))>
                    <label class="form-check-label" for="service-faq-{{ $id }}">Currently unavailable FAQ</label>
                </div>
            @endforeach
        </x-admin.form-section>

        <x-admin.form-section title="Visibility and Ordering">
            <p>Saved services are public.</p>
            <label class="form-label" for="sort_order">Catalogue order</label>
            <input class="form-control" id="sort_order" name="sort_order" type="number" min="0" max="65535" required
                value="{{ $oldText('sort_order', $service->sort_order ?? 0) }}"
                aria-describedby="sort-order-help{{ $errors->has('sort_order') ? ' sort_order-error' : '' }}"
                @error('sort_order') aria-invalid="true" @enderror>
            <p class="form-text" id="sort-order-help">Lower numbers appear first. Services with the same order retain their creation order.</p>
            <x-admin.field-error name="sort_order" id="sort_order"/>
        </x-admin.form-section>
        <div class="admin-form-actions">
            <button class="btn btn-primary" type="submit">{{ $service->exists ? 'Save changes' : 'Create service' }}</button>
            @can('services.view')<a class="btn btn-outline-secondary" href="{{ route('services.index') }}">Cancel</a>@endcan
        </div>
    </form>
</x-admin-layout>
