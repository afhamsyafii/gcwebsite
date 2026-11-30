@if($awards->isNotEmpty())
    <section class="about-section-panel" aria-labelledby="about-recognition">
        <div class="about-shell">
            <p class="about-kicker">Recognition and achievements</p>
            <h2 id="about-recognition">Recognised for our journey.</h2>
            <ul class="about-awards" role="list">
                @foreach($awards as $award)
                    <li>
                        <div class="about-awards__image">
                            @if($image = \App\Support\PublicImages::availableUrl($award->file_path))
                                <img src="{{ $image }}" alt="" width="280" height="164" loading="lazy" decoding="async">
                            @else
                                <i class="bi bi-award" aria-hidden="true"></i>
                            @endif
                        </div>
                        <div class="about-awards__info">
                            <h3>{{ $award->accomplishment_name }}</h3>
                            @if($award->award_by)<p>{{ $award->award_by }}</p>@endif
                            @if($award->award_date && \App\Services\Corporate\Media::verifiedDate($award->award_date))
                                <time datetime="{{ $award->award_date }}">{{ \App\Services\Corporate\Media::dateLabel($award->award_date) }}</time>
                            @endif
                            @if($award->desc)<p>{{ $award->desc }}</p>@endif
                        </div>
                    </li>
                @endforeach
            </ul>
        </div>
    </section>
@endif

@if($businessPartners->isNotEmpty() || $educationPartners->isNotEmpty())
    <section class="about-section-panel about-neutral" aria-labelledby="about-partnerships">
        <div class="about-shell">
            <p class="about-kicker">Stronger through collaboration</p>
            <div class="about-partner-heading">
                <h2 id="about-partnerships">Trusted relationships.<br>Shared ambitions.</h2>
                <p>Working with organisations and institutions to advance digital capabilities.</p>
            </div>
            @foreach(['Business Partners' => $businessPartners, 'Education and Institutional Partners' => $educationPartners] as $title => $partners)
                @if($partners->isNotEmpty())
                    <h3 class="about-partner-title">{{ $title }}</h3>
                    <ul class="about-partners" role="list">
                        @foreach($partners as $partner)
                            <li>
                                @if($image = \App\Support\PublicImages::availableUrl($partner->file_path))
                                    <img src="{{ $image }}" alt="" width="144" height="65" loading="lazy" decoding="async">
                                @else
                                    <i class="bi bi-buildings" aria-hidden="true"></i>
                                @endif
                                <span>{{ $partner->name }}</span>
                            </li>
                        @endforeach
                    </ul>
                @endif
            @endforeach
        </div>
    </section>
@endif
