@if(filled($job->employment_type) || filled($job->work_type))
    <ul class="career-meta" aria-label="Vacancy details">
        @if(filled($job->employment_type))<li><i class="bi bi-briefcase" aria-hidden="true"></i>{{ $job->employment_type }}</li>@endif
        @if(filled($job->work_type))<li><i class="bi bi-buildings" aria-hidden="true"></i>{{ $job->work_type }}</li>@endif
    </ul>
@endif
