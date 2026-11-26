<fieldset class="border rounded p-3" data-section-row>
    <legend class="float-none w-auto px-2 fs-6 fw-semibold" data-row-title>{{ ucfirst($rowLabel) }} {{ $position + 1 }}</legend>
    <div class="row g-3">
        @foreach(['title' => ['Title', 140], 'description' => ['Description', 600]] + ($kind === 'capability' ? ['icon' => ['Bootstrap icon (optional)', 255]] : []) as $field => [$label, $limit])
            @php
                $id = "service-$kind-$position-$field";
                $name = "sections.$kind.$position.$field";
                $value = is_string($row[$field] ?? null) ? $row[$field] : '';
            @endphp
            <div class="{{ $field === 'description' ? 'col-12' : 'col-md' }}">
                <label class="form-label" data-row-label="{{ $field }}" for="{{ $id }}">{{ $label }}</label>
                @if($field === 'description')
                    <textarea class="form-control" rows="2" data-row-field="{{ $field }}" id="{{ $id }}"
                        name="sections[{{ $kind }}][{{ $position }}][{{ $field }}]" required maxlength="{{ $limit }}"
                        @if(!$template && $errors->has($name)) aria-invalid="true" aria-describedby="{{ $id }}-error" @endif>{{ $value }}</textarea>
                @else
                    <input class="form-control" type="text" data-row-field="{{ $field }}" id="{{ $id }}"
                        name="sections[{{ $kind }}][{{ $position }}][{{ $field }}]"
                        maxlength="{{ $limit }}" value="{{ $value }}" @required($field !== 'icon')
                        @if(!$template && $errors->has($name)) aria-invalid="true" aria-describedby="{{ $id }}-error" @endif>
                @endif
                @if(!$template && $errors->has($name))
                    <p class="admin-field-error" id="{{ $id }}-error" data-row-error="{{ $field }}">{{ $errors->first($name) }}</p>
                @endif
            </div>
        @endforeach
    </div>
    <div data-row-controls hidden><div class="d-flex flex-wrap gap-2 mt-3">
        <button class="btn btn-sm btn-outline-secondary" type="button" data-row-action="up">Move up</button>
        <button class="btn btn-sm btn-outline-secondary" type="button" data-row-action="down">Move down</button>
        <button class="btn btn-sm btn-outline-danger" type="button" data-row-action="remove">Remove</button>
    </div></div>
</fieldset>
