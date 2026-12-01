@php
    $fields = [
        'full_name' => ['Full name', 'text', 255, 'name', 'Your name'],
        'email' => ['Email address', 'email', 254, 'email', 'Your email'],
        'phone' => ['Phone number', 'tel', 20, 'tel', 'Your phone number'],
        'subject' => ['Subject', 'text', 255, null, 'Enquiry subject'],
        'message' => ['Your message', 'textarea', 10000, null, 'Tell us about your requirements…'],
    ];
@endphp
<section class="contact-enquiry" aria-labelledby="contact-enquiry-title">
    <h2 id="contact-enquiry-title">Send us an enquiry.</h2>
    <p class="contact-supporting">Tell us a little about what you're looking for. Fields marked * are required.</p>

    @if(isset($submissionError) || $errors->any())
        <section class="contact-errors" role="alert" tabindex="-1" aria-labelledby="contact-errors-title" data-contact-errors>
            <h3 id="contact-errors-title">{{ isset($submissionError) ? 'Enquiry could not be processed' : 'Check your enquiry' }}</h3>
            @if(isset($submissionError))<p>{{ $submissionError }}</p>@endif
            @if($errors->any())
                <ul>
                    @foreach($errors->getMessages() as $field => $messages)
                        @foreach($messages as $error)
                            <li>
                                @if(isset($fields[$field]))
                                    <a href="#contact-{{ $field }}">{{ $error }}</a>
                                @else
                                    {{ $error }}
                                @endif
                            </li>
                        @endforeach
                    @endforeach
                </ul>
            @endif
        </section>
    @endif

    <p class="visually-hidden" role="status" data-contact-status></p>
    <form action="{{ route('contact.store') }}" method="post" class="contact-form" data-contact-form>
        @csrf
        <input type="hidden" name="submission_token" value="{{ $submissionToken }}">
        <div class="contact-fields">
            @foreach($fields as $field => [$label, $type, $limit, $autocomplete, $placeholder])
                @php
                    $id = 'contact-'.$field;
                    $error = $errors->has($field) ? $id.'-error' : null;
                    $value = old($field);
                    $value = is_string($value) && mb_strlen($value) <= $limit ? $value : '';
                    $description = implode(' ', array_filter([$field === 'message' ? 'contact-privacy' : null, $error]));
                @endphp
                <div @class(['contact-field', 'contact-field--full' => $type === 'textarea'])>
                    <label for="{{ $id }}">{{ $label }} *</label>
                    @if($type === 'textarea')
                        <textarea id="{{ $id }}" name="{{ $field }}" maxlength="{{ $limit }}" rows="5" required
                            placeholder="{{ $placeholder }}" aria-describedby="{{ $description }}"
                            @if($error) aria-invalid="true" @endif>{{ $value }}</textarea>
                    @else
                        <input id="{{ $id }}" name="{{ $field }}" type="{{ $type }}" maxlength="{{ $limit }}" value="{{ $value }}" required
                            placeholder="{{ $placeholder }}"
                            @if($autocomplete) autocomplete="{{ $autocomplete }}" @endif
                            @if($error) aria-invalid="true" aria-describedby="{{ $description }}" @endif>
                    @endif
                    @error($field)<p class="contact-field-error" id="{{ $error }}">{{ $message }}</p>@enderror
                </div>
            @endforeach
        </div>
        <p id="contact-privacy" class="contact-guidance">We use your information to respond to your enquiry. Please avoid sharing unnecessary sensitive information.</p>
        <x-security.recaptcha scope="contact" :company="$company" />
        <button class="contact-button contact-submit" type="submit">
            <span>Send message</span> <i class="bi bi-arrow-right" aria-hidden="true"></i>
        </button>
        <p class="contact-guidance"><i class="bi bi-lock" aria-hidden="true"></i> Your message is reviewed by authorised staff.</p>
    </form>
</section>
