@php
    $milestone = $section === 'milestones';
    $type = $milestone ? 'Milestone' : 'Value';
    $entryName = $section.'['.$key.']';
    $entryId = 'profile-'.$section.'-'.$key;
    $errorName = $section.'.'.$key;
    $saved = $milestone && ! empty($row['id']) ? collect($profile->milestones)->firstWhere('id', $row['id']) : null;
@endphp
<fieldset class="border rounded p-3" data-profile-row>
    <legend class="h6 float-none w-auto px-2">{{ $type }}</legend>
    <input type="hidden" name="{{ $entryName }}[id]" value="{{ $scalar($row['id'] ?? '') }}">
    <div class="row g-3">
        <div class="col-md-8">
            <label class="form-label" for="{{ $entryId }}-title">{{ $type }} title</label>
            <input class="form-control" id="{{ $entryId }}-title" name="{{ $entryName }}[title]" maxlength="120" value="{{ $scalar($row['title'] ?? '') }}" required>
            <x-admin.field-error :name="$errorName.'.title'" :id="$entryId.'-title'" />
        </div>
        <div class="col-md-4">
            <label class="form-label" for="{{ $entryId }}-order">Display order</label>
            <input class="form-control" id="{{ $entryId }}-order" name="{{ $entryName }}[sort_order]" type="number" min="0" max="10000" value="{{ $scalar($row['sort_order'] ?? 0) }}">
            <x-admin.field-error :name="$errorName.'.sort_order'" :id="$entryId.'-order'" />
        </div>
        <div class="col-12">
            <label class="form-label" for="{{ $entryId }}-description">Description</label>
            <textarea class="form-control" id="{{ $entryId }}-description" name="{{ $entryName }}[description]" maxlength="{{ $milestone ? 700 : 600 }}" rows="2" required>{{ $scalar($row['description'] ?? '') }}</textarea>
            <x-admin.field-error :name="$errorName.'.description'" :id="$entryId.'-description'" />
        </div>
        @if($milestone)
            <div class="col-md-5">
                <label class="form-label" for="{{ $entryId }}-date">Verified date</label>
                <input class="form-control" id="{{ $entryId }}-date" name="{{ $entryName }}[date]" maxlength="10" placeholder="YYYY, YYYY-MM or YYYY-MM-DD" value="{{ $scalar($row['date'] ?? '') }}" required>
                <x-admin.field-error :name="$errorName.'.date'" :id="$entryId.'-date'" />
            </div>
            <div class="col-md-7">
                <x-admin.image-input :id="$entryId.'-image'" :name="$entryName.'[image]'" label="Optional milestone image" policy="corporate-milestone" :error-name="'milestones.'.$key.'.image'" :current="\App\Support\PublicImages::availableUrl($saved['image_path'] ?? null)" />
                <x-admin.field-error :name="$errorName.'.image'" :id="$entryId.'-upload'" />
                <label class="form-label mt-2" for="{{ $entryId }}-alt">Alternative text</label>
                <input class="form-control" id="{{ $entryId }}-alt" name="{{ $entryName }}[image_alt]" maxlength="180" value="{{ $scalar($row['image_alt'] ?? '') }}">
                <x-admin.field-error :name="$errorName.'.image_alt'" :id="$entryId.'-alt'" />
                @if(! empty($saved['image_path']))
                    <div class="form-check">
                        <input class="form-check-input" id="{{ $entryId }}-remove-image" type="checkbox" value="1" name="{{ $entryName }}[remove_image]" @checked(!empty($row['remove_image']))>
                        <label class="form-check-label" for="{{ $entryId }}-remove-image">Remove milestone image</label>
                    </div>
                @endif
            </div>
        @else
            <div class="col-md-5">
                <label class="form-label" for="{{ $entryId }}-icon">Bootstrap icon class</label>
                <input class="form-control" id="{{ $entryId }}-icon" name="{{ $entryName }}[icon]" maxlength="100" placeholder="bi bi-diamond" value="{{ $scalar($row['icon'] ?? '') }}">
                <x-admin.field-error :name="$errorName.'.icon'" :id="$entryId.'-icon'" />
            </div>
        @endif
        <div class="col-12 d-flex flex-wrap gap-3">
            <div class="form-check">
                <input type="hidden" name="{{ $entryName }}[is_active]" value="0">
                <input class="form-check-input" id="{{ $entryId }}-active" type="checkbox" value="1" name="{{ $entryName }}[is_active]" @checked(!empty($row['is_active']))>
                <label class="form-check-label" for="{{ $entryId }}-active">Show on About Us</label>
            </div>
            @if($key !== '__row__')
                <div class="form-check">
                    <input class="form-check-input" id="{{ $entryId }}-remove" type="checkbox" value="1" name="{{ $entryName }}[remove]" @checked(!empty($row['remove']))>
                    <label class="form-check-label" for="{{ $entryId }}-remove">Remove on save</label>
                </div>
            @else
                <button class="btn btn-sm btn-outline-secondary" type="button" data-profile-discard>Discard new {{ strtolower($type) }}</button>
            @endif
        </div>
    </div>
</fieldset>
