@if($awards->isNotEmpty())
    <section class="about-section-panel" aria-labelledby="about-recognition">
        <div class="container">
            <p class="about-kicker"><i class="bi bi-diamond-fill" aria-hidden="true"></i> Recognition and achievements</p>
            <h2 id="about-recognition">Recognised for our journey.</h2>
            <p class="about-awards-intro">Recognition of our work and milestones.</p>
            <ul class="about-awards" role="list">
                @foreach($awards as $award)
                    @php
                        $image = \App\Support\PublicImages::availableUrl($award->file_path);
                        $date = $award->award_date && \App\Services\Corporate\Media::verifiedDate($award->award_date) ? $award->award_date : null;
                    @endphp
                    <li class="about-award{{ $image ? ' about-award--has-image' : '' }}">
                        @if($date)
                            <time class="about-award__date" datetime="{{ $date }}">{{ \App\Services\Corporate\Media::dateLabel($date) }}</time>
                        @endif
                        @if($image)
                            <div class="about-award__image">
                                <img src="{{ $image }}" alt="" width="208" height="112" loading="lazy" decoding="async">
                            </div>
                        @endif
                        <div class="about-award__info">
                            <h3>{{ $award->accomplishment_name }}</h3>
                            @if($award->award_by)<p class="about-award__organisation">{{ $award->award_by }}</p>@endif
                            @if($award->desc)<p>{{ $award->desc }}</p>@endif
                        </div>
                    </li>
                @endforeach
            </ul>
        </div>
    </section>
@endif

@if(collect($partnerGroups)->contains(fn ($group) => $group[1]->isNotEmpty() || $group[1]->cursor()))
    <section class="about-section-panel about-neutral" aria-labelledby="about-partnerships">
        <div class="container">
            <p class="about-kicker"><i class="bi bi-diamond-fill" aria-hidden="true"></i> Stronger through collaboration</p>
            <div class="about-partner-heading">
                <h2 id="about-partnerships">Trusted relationships.<br>Shared ambitions.</h2>
                <p>Working with organisations and institutions to advance digital capabilities.</p>
            </div>
            <div class="about-partner-groups">
                @foreach($partnerGroups as $key => [$title, $partners])
                    @continue($partners->isEmpty() && ! $partners->cursor())
                    @include('frontend.about.partner-group')
                @endforeach
            </div>
        </div>
    </section>
@endif
