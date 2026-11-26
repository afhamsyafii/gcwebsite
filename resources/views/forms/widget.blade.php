@php
    $preview=$preview??false;
    $captcha=app(\App\Services\Forms\Recaptcha::class);
    $requiresCaptcha=$captcha->required($form->requires_recaptcha);
    $captchaSettings=$captcha->settings();
    $sameForm=(string)old('form_context')===(string)$form->id;
    $prefix='form-'.$form->id.'-'.\Illuminate\Support\Str::lower(\Illuminate\Support\Str::random(6));
@endphp
<div class="custom-form-widget border rounded p-3 my-3">
@if($embedded??false)<h2 class="h4">{{ $form->title }}</h2><p>{{ $form->public_description }}</p>@endif
@if(session('form_success_'.$form->id))<div class="alert alert-success" role="status">{{ session('form_success_'.$form->id) }}</div>@endif
@if($sameForm && $errors->any())<div class="alert alert-danger" role="alert"><ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
@if($preview || $form->available())
<form method="post" @unless($preview)action="{{ route('forms.submit',$form->slug) }}"@endunless enctype="multipart/form-data" data-dynamic-form data-preview="{{ $preview?'yes':'no' }}">
@csrf<input type="hidden" name="form_context" value="{{ $form->id }}">@unless($preview)<input type="hidden" name="submission_token" value="{{ app(\App\Services\Forms\Submissions::class)->token($form) }}">@endunless
@foreach($form->fields as $item)
@php
    $field=$item->definition;$key=$field['key'];$type=$field['type'];$id=$prefix.'-'.$key;
    $raw=$sameForm?old('values.'.$key,$field['default']??''):($field['default']??'');
    $value=is_scalar($raw)?(string)$raw:'';
    $chosen=is_array($raw)?array_filter($raw,'is_string'):preg_split('/\R/',$value);
@endphp
<div class="mb-3" data-field-key="{{ $key }}" data-condition-key="{{ $field['condition']['key']??'' }}" data-condition-value="{{ $field['condition']['value']??'' }}">
@if($type==='heading')<h3 class="h5">{{ $field['label'] }}</h3>
@elseif($type==='description')<p>{{ $field['label'] }}</p>
@elseif($type==='divider')<hr>
@elseif($type==='hidden')<input type="hidden" name="values[{{ $key }}]" value="{{ $field['default']??'' }}">
@elseif(in_array($type,['checkbox','consent']))
<input type="hidden" name="values[{{ $key }}]" value="0"><div class="form-check"><input type="checkbox" class="form-check-input" name="values[{{ $key }}]" id="{{ $id }}" value="1" @checked(in_array($value,['1','yes','on'],true)) @required($type==='consent'||($field['required']??false))><label class="form-check-label" for="{{ $id }}">{{ $field['label'] }} @if($type==='consent'||($field['required']??false))<span aria-label="required">*</span>@endif</label></div>
@elseif(in_array($type,['radio','checkboxes']))
<fieldset><legend class="fs-6">{{ $field['label'] }} @if($field['required']??false)<span aria-label="required">*</span>@endif</legend>@foreach($field['options'] as $option)<div class="form-check"><input class="form-check-input" type="{{ $type==='radio'?'radio':'checkbox' }}" id="{{ $id }}-{{ $loop->index }}" name="values[{{ $key }}]{{ $type==='checkboxes'?'[]':'' }}" value="{{ $option }}" @checked($type==='radio'?$value===$option:in_array($option,$chosen,true)) @required($type==='radio'&&($field['required']??false))><label class="form-check-label" for="{{ $id }}-{{ $loop->index }}">{{ $option }}</label></div>@endforeach</fieldset>
@else
<label class="form-label" for="{{ $id }}">{{ $field['label'] }} @if($field['required']??false)<span aria-label="required">*</span>@endif</label>
@if($type==='textarea')<textarea class="form-control" id="{{ $id }}" name="values[{{ $key }}]" placeholder="{{ $field['placeholder']??'' }}" maxlength="{{ $field['max_length']??2000 }}" @required($field['required']??false)>{{ $value }}</textarea>
@elseif($type==='select')<select class="form-select" id="{{ $id }}" name="values[{{ $key }}]" @required($field['required']??false)><option value="">{{ $field['placeholder']??'Choose an option' }}</option>@foreach($field['options'] as $option)<option value="{{ $option }}" @selected($value===$option)>{{ $option }}</option>@endforeach</select>
@else<input class="form-control" id="{{ $id }}" name="values[{{ $key }}]" type="{{ ['phone'=>'tel','file'=>'file','email'=>'email','number'=>'number','date'=>'date','time'=>'time','url'=>'url'][$type]??'text' }}" @if($type!=='file')value="{{ $value }}"@else accept="{{ '.'.implode(',.',$field['extensions']??['pdf']) }}"@endif placeholder="{{ $field['placeholder']??'' }}" @if($type==='number')step="any" @isset($field['min'])min="{{ $field['min'] }}"@endisset @isset($field['max'])max="{{ $field['max'] }}"@endisset @endif @required($field['required']??false)>
@endif
@endif
@if(!empty($field['help']))<div class="form-text">{{ $field['help'] }}</div>@endif
</div>
@endforeach
@if($requiresCaptcha && !$preview)
@if($captchaSettings->enabled && $captchaSettings->site_key)<div class="g-recaptcha mb-3" data-sitekey="{{ $captchaSettings->site_key }}"></div>@once<script src="https://www.google.com/recaptcha/api.js" async defer></script>@endonce
@else<div class="alert alert-warning">Security verification is unavailable. Please contact Gold-Cheers or try again later.</div>@endif
@endif
<button class="btn btn-primary" type="submit" @disabled($preview||($requiresCaptcha&&(!$captchaSettings->enabled||!$captchaSettings->site_key)))>{{ $form->submit_button_text }}</button>
<p class="small text-muted mt-3">Up to {{ config('forms.max_files') }} private attachments, {{ (int)(config('forms.max_upload_bytes')/1024/1024) }} MB combined. Files must meet each field's configured limits.</p>
</form>
@else<div class="alert alert-secondary">This form is not currently accepting submissions.</div>@endif
</div>
@once<script src="{{ asset('js/public-forms.js') }}" defer></script>@endonce
