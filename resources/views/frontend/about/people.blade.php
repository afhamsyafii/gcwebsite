<ul class="about-people" role="list">
    @foreach($group as $person)
        @php
            $portrait = \App\Support\PublicImages::availableUrl($person->file_path);
            $linkedin = $person->publish_linkedin ? \App\Support\SafeUrls::linkedInProfile($person->employee_linkedln) : null;
        @endphp
        <li>
            <div class="about-portrait">
                @if($portrait)
                    <img src="{{ $portrait }}" alt="" width="360" height="430" loading="lazy" decoding="async">
                @else
                    <i class="bi bi-person-fill" aria-hidden="true"></i>
                @endif
            </div>
            <h4>{{ $person->employee_name }}</h4>
            <p>{{ $person->employee_designation }}</p>
            @if($person->bio)<p class="about-bio">{{ $person->bio }}</p>@endif
            @if($linkedin)
                <a class="about-person-link" href="{{ $linkedin }}" target="_blank" rel="noopener noreferrer">
                    <i class="bi bi-linkedin" aria-hidden="true"></i>
                    <span class="visually-hidden">{{ $person->employee_name }} on LinkedIn (opens in a new tab)</span>
                </a>
            @endif
        </li>
    @endforeach
</ul>
