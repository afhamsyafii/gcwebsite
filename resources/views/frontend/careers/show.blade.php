<x-front-layout>
    <x-slot:head>@vite('resources/css/recruitment.css')</x-slot:head>
    <div class="careers-public recruitment">
        <x-breadcrumb compact :title="$career->career_title" :links="[['url' => route('frontend.careers.index'), 'label' => 'Careers'], ['label' => $career->career_title]]" />
        <article class="container career-detail">
            <header class="career-page-header">
                <p class="career-eyebrow"><i class="bi bi-diamond-fill" aria-hidden="true"></i> Open opportunity</p>
                <h1>{{ $career->career_title }}</h1>
                @include('frontend.careers.meta', ['job' => $career])
            </header>

            <div class="career-detail__layout">
                <aside class="career-apply-panel" aria-labelledby="career-ready">
                    <h2 id="career-ready">Ready to apply?</h2>
                    @if(filled($career->employment_type) || filled($career->work_type))
                        <dl class="career-apply-panel__details">
                            @if(filled($career->employment_type))
                                <div><dt>Employment type</dt><dd>{{ $career->employment_type }}</dd></div>
                            @endif
                            @if(filled($career->work_type))
                                <div><dt>Work arrangement</dt><dd>{{ $career->work_type }}</dd></div>
                            @endif
                        </dl>
                    @endif
                    <a class="career-button" href="{{ route('frontend.careers.apply', $career->slug) }}">Apply now <i class="bi bi-arrow-right" aria-hidden="true"></i></a>
                    <p><i class="bi bi-lock" aria-hidden="true"></i> Your application is reviewed privately.</p>
                </aside>
                <div class="career-detail__body">
                    <h2>About the role</h2>
                    @if($description !== '')
                        <div class="career-description">{!! $description !!}</div>
                    @else
                        <p class="career-lede">A role description is currently unavailable.</p>
                    @endif
                    <p class="career-back">
                        <a href="{{ route('frontend.careers.index') }}#open-positions"><i class="bi bi-arrow-left" aria-hidden="true"></i> Back to Careers</a>
                    </p>
                </div>
            </div>

            @if($openPosition->isNotEmpty())
                <section class="career-other" aria-labelledby="career-other">
                    <h2 id="career-other">Other opportunities</h2>
                    @foreach($openPosition as $job)
                        @include('frontend.careers.card', ['compact' => true])
                    @endforeach
                </section>
            @endif
        </article>
    </div>
</x-front-layout>
