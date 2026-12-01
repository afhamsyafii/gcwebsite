<section class="bs-quotation" id="service-form" tabindex="-1" aria-labelledby="quotation-title">
    <div class="container bs-quotation-layout">
        <div>
            <h2 id="quotation-title">Have something in mind?</h2>
            <p>Tell us what you want to achieve and where you need help. We’ll use your requirements to understand the scope of your project.</p>
            @if($phoneLink = \App\Support\ContactLinks::phone($company->phone))
                <a class="bs-text-link" href="{{ $phoneLink }}"><i class="bi bi-telephone" aria-hidden="true"></i> {{ $company->phone }}</a>
            @endif
            @if($emailLink = \App\Support\ContactLinks::email($company->email))
                <a class="bs-text-link" href="{{ $emailLink }}"><i class="bi bi-envelope" aria-hidden="true"></i> {{ $company->email }}</a>
            @endif
        </div>
        <form class="bs-quote-form" action="{{ route('services.quote', $service->service_slug) }}" method="post"
            data-website-message aria-labelledby="quote-form-title" aria-describedby="quote-service">
            @csrf
            <input type="hidden" name="submission_token" value="{{ $submissionToken }}">
            <h3 id="quote-form-title">Request a quote</h3>
            <p id="quote-service">Service: <strong>{{ $service->service_title }}</strong></p>
            @if(isset($submissionError))
                <div class="bs-feedback bs-feedback--error" role="alert" tabindex="-1" data-quote-feedback>{{ $submissionError }}</div>
            @elseif($errors->any())
                <div class="bs-feedback bs-feedback--error" role="alert" tabindex="-1" data-quote-feedback>
                    <p>Check the details below and submit your request again.</p>
                    @foreach(['submission_token', 'form'] as $key)
                        @error($key)<p>{{ $message }}</p>@enderror
                    @endforeach
                </div>
            @elseif(session('success'))
                <div class="bs-feedback bs-feedback--success" role="status" tabindex="-1" data-quote-feedback>{{ session('success') }}</div>
            @endif

            @foreach([
                'full_name' => ['Full name', 'text', 'name', 255],
                'email' => ['Email address', 'email', 'email', 254],
                'phone' => ['Phone number', 'tel', 'tel', 20],
                'message' => ['Project requirements', 'textarea', null, 10000],
            ] as $field => [$label, $type, $autocomplete, $limit])
                @php($value = old($field))
                <div class="bs-field">
                    <label for="quote-{{ $field }}">{{ $label }}</label>
                    @if($type === 'textarea')
                        <textarea id="quote-{{ $field }}" name="{{ $field }}" required rows="4" maxlength="{{ $limit }}"
                            @error($field) aria-invalid="true" aria-describedby="quote-{{ $field }}-error" @enderror>{{ is_string($value) ? $value : '' }}</textarea>
                    @else
                        <input id="quote-{{ $field }}" name="{{ $field }}" type="{{ $type }}" autocomplete="{{ $autocomplete }}"
                            value="{{ is_string($value) ? $value : '' }}" required maxlength="{{ $limit }}"
                            @error($field) aria-invalid="true" aria-describedby="quote-{{ $field }}-error" @enderror>
                    @endif
                    @error($field)<p class="bs-field-error" id="quote-{{ $field }}-error">{{ $message }}</p>@enderror
                </div>
            @endforeach
            <x-security.recaptcha scope="service_quote" />
            <button class="bs-button" type="submit">Submit Request <i class="bi bi-arrow-right" aria-hidden="true"></i></button>
        </form>
    </div>
</section>
<script src="{{ asset('js/website-messages.js') }}" defer></script>
