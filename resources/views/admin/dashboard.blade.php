<x-admin-layout>
    <x-admin.page-heading>
        <x-slot:title>Dashboard</x-slot:title>
    </x-admin.page-heading>

    <div class="admin-dashboard">
        <section class="card">
            <div class="card-body admin-welcome">
                <span class="admin-stat-icon" aria-hidden="true"><i class="bi bi-speedometer2"></i></span>
                <div>
                    <h2 class="mb-1">{{ $greeting }}, {{ $staff->name }}</h2>
                    <time datetime="{{ $today->toDateString() }}">{{ $today->format('l, j F Y') }}</time>
                    <p class="mb-0 mt-1">Here’s what’s happening across the website areas you can access.</p>
                </div>
            </div>
        </section>

        @if($analytics || $insights || $recruitment)
            <section class="admin-kpis" aria-label="Key metrics">
                @if($analytics && $analytics['available'])
                    <x-admin.stat-card label="Page views today" :value="$analytics['today']" icon="people" href="#visitor-trends">
                        Recorded website visits
                    </x-admin.stat-card>
                    <x-admin.stat-card label="Page views this month" :value="$analytics['month']" icon="bar-chart" href="#visitor-trends">
                        {{ number_format($analytics['year']) }} this year · {{ number_format($analytics['total']) }} all time (retained)
                    </x-admin.stat-card>
                @endif
                @if($insights)
                    <x-admin.stat-card :label="$insights['label']" :value="$insights['total']" icon="newspaper" :href="route('insights.index')">
                        {{ number_format($insights['blog']) }} blog · {{ number_format($insights['event']) }} event
                    </x-admin.stat-card>
                @endif
                @if($recruitment)
                    <x-admin.stat-card label="Job applications" :value="$recruitment['count']" icon="clipboard2" :href="route('admin.applications.index')">
                        {{ $applicationPeriods[$applicationPeriod] }}
                        · <a href="#application-reporting-period">Change period</a>
                        @if($recruitment['change'] !== null)
                            <div>{{ sprintf('%+.1f%%', $recruitment['change']) }} vs. the equivalent previous period</div>
                        @endif
                    </x-admin.stat-card>
                @endif
            </section>
        @endif

        @if($analytics || $quickActions)
            <div class="admin-chart-row {{ $analytics && $quickActions ? 'has-quick-actions' : '' }}">
                @if($analytics)
                        <section class="card" id="visitor-trends" aria-labelledby="visitor-heading" tabindex="-1">
                            <div class="card-body">
                                <div class="admin-section-heading">
                                    <h2 id="visitor-heading">Page-view trends</h2>
                                    <form class="admin-chart-filter" method="get">
                                        @if($recruitment && $applicationPeriod !== 'all')<input type="hidden" name="filter" value="{{ $applicationPeriod }}">@endif
                                        <label class="visually-hidden" for="visitor-period">Page-view date range</label>
                                        <select class="form-select form-select-sm" id="visitor-period" name="period">
                                            @foreach($periods as $key => $label)<option value="{{ $key }}" @selected($period === $key)>{{ $label }}</option>@endforeach
                                        </select>
                                        <button class="btn btn-sm btn-outline-secondary">Apply</button>
                                    </form>
                                </div>
                                <p class="small text-muted mb-2">Reporting timezone {{ $analytics['timezone'] }}.
                                    @unless($analytics['enabled']) Analytics collection is disabled. @endunless
                                </p>
                                @if(! $analytics['available'])
                                    <x-admin.empty-state icon="graph-up">Analytics data is temporarily unavailable.</x-admin.empty-state>
                                @elseif(array_sum($analytics['values']) > 0)
                                    <div class="admin-chart" data-visitor-chart aria-hidden="true" hidden></div>
                                    <script type="application/json" id="visitor-chart-data">{!! json_encode(['labels' => $analytics['labels'], 'values' => $analytics['values']], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) !!}</script>
                                    <details class="admin-chart-data mt-2" open>
                                        <summary>View page views by {{ $period === 'year' ? 'month' : 'day' }}</summary>
                                        <x-admin.table-region label="Page views">
                                            <table class="table table-sm">
                                                <thead><tr><th scope="col">Period</th><th scope="col">Page views</th></tr></thead>
                                                <tbody>
                                                @foreach($analytics['labels'] as $index => $label)
                                                    <tr><th scope="row">{{ $label }}</th><td>{{ number_format($analytics['values'][$index]) }}</td></tr>
                                                @endforeach
                                                </tbody>
                                            </table>
                                        </x-admin.table-region>
                                    </details>
                                @else
                                    <x-admin.empty-state icon="graph-up">No page views recorded for this date range.</x-admin.empty-state>
                                @endif
                            </div>
                        </section>
                @endif
                @if($quickActions)
                            <section class="card">
                                <div class="card-body">
                                    <div class="admin-section-heading"><h2>Quick actions</h2></div>
                                    <ul class="admin-quick-list">
                                        @foreach(array_slice($quickActions, 0, 5) as [$label, $icon, $route])
                                            <li><a href="{{ route($route) }}"><i class="bi bi-{{ $icon }}" aria-hidden="true"></i>{{ $label }}<i class="bi bi-arrow-right" aria-hidden="true"></i></a></li>
                                        @endforeach
                                    </ul>
                                    @if(count($quickActions) > 5)
                                        <details class="admin-more-actions">
                                            <summary>More actions</summary>
                                            <ul class="admin-quick-list">
                                                @foreach(array_slice($quickActions, 5) as [$label, $icon, $route])
                                                    <li><a href="{{ route($route) }}"><i class="bi bi-{{ $icon }}" aria-hidden="true"></i>{{ $label }}<i class="bi bi-arrow-right" aria-hidden="true"></i></a></li>
                                                @endforeach
                                            </ul>
                                        </details>
                                    @endif
                                </div>
                            </section>
                @endif
            </div>
        @endif

        @if($messages !== null || $insights || $recruitment)
            <div class="admin-activity">
                @if($messages !== null)
                    <x-admin.activity-panel title="Recent contact messages" :href="route('admin.contacts.index')">
                        @if($messages->isEmpty())
                            <x-admin.empty-state icon="envelope">No contact messages yet.</x-admin.empty-state>
                        @else
                            <x-admin.table-region label="Recent contact messages">
                                <table class="table table-sm">
                                    <thead><tr><th scope="col">Message</th><th scope="col">Received</th></tr></thead>
                                    <tbody>
                                    @foreach($messages as $message)
                                        <tr>
                                            <td><a href="{{ route('admin.contacts.show', $message) }}">{{ $message->subject ?: 'Contact message' }}</a><div class="text-body-secondary small">{{ $message->full_name }}</div></td>
                                            <td class="text-nowrap"><time datetime="{{ $message->created_at?->toAtomString() }}">{{ $message->created_at?->format('j M H:i') ?? 'Unknown' }}</time></td>
                                        </tr>
                                    @endforeach
                                    </tbody>
                                </table>
                            </x-admin.table-region>
                        @endif
                    </x-admin.activity-panel>
                @endif

                @if($recruitment)
                    <x-admin.activity-panel title="Recent applications" :href="route('admin.applications.index')">
                        <div class="mb-3" id="application-reporting-period">
                            <form class="admin-chart-filter" method="get">
                                @if($analytics)<input type="hidden" name="period" value="{{ $period }}">@endif
                                <label class="visually-hidden" for="application-period">Application date range</label>
                                <select class="form-select form-select-sm" id="application-period" name="filter">
                                    @foreach($applicationPeriods as $key => $label)<option value="{{ $key }}" @selected($applicationPeriod === $key)>{{ $label }}</option>@endforeach
                                </select>
                                <button class="btn btn-sm btn-outline-secondary">Apply</button>
                            </form>
                        </div>
                        @if($recruitment['recent']->isEmpty())
                            <x-admin.empty-state icon="clipboard2">No applications received yet.</x-admin.empty-state>
                        @else
                            <x-admin.table-region label="Recent applications">
                                <table class="table table-sm">
                                    <thead><tr><th scope="col">Applicant</th><th scope="col">Status</th></tr></thead>
                                    <tbody>
                                    @foreach($recruitment['recent'] as $application)
                                        <tr>
                                            <td><a href="{{ route('applications.show', $application) }}">{{ $application->full_name }}</a><div class="text-body-secondary small">{{ $application->career?->career_title ?? 'Vacancy unavailable' }}</div></td>
                                            <td><x-admin.status :value="$application->status ?? 'Unknown'"/><div class="small text-body-secondary"><time datetime="{{ $application->created_at?->toAtomString() }}">{{ $application->created_at?->format('j M H:i') ?? 'Unknown' }}</time></div></td>
                                        </tr>
                                    @endforeach
                                    </tbody>
                                </table>
                            </x-admin.table-region>
                        @endif
                    </x-admin.activity-panel>
                @endif

                @if($insights)
                    <x-admin.activity-panel title="Recently updated Insights" :href="route('insights.index')">
                        @if($insights['recent']->isEmpty())
                            <x-admin.empty-state icon="newspaper">No Insights to show.</x-admin.empty-state>
                        @else
                            <x-admin.table-region label="Recently updated Insights">
                                <table class="table table-sm">
                                    <thead><tr><th scope="col">Title</th><th scope="col">Updated</th></tr></thead>
                                    <tbody>
                                    @foreach($insights['recent'] as $insight)
                                        @php($canEditInsight = $insights['canEdit'] && ($insight->status !== 'published' || $insights['canPublish']))
                                        <tr>
                                            <td><a href="{{ route($canEditInsight ? 'insights.edit' : 'admin.insights.read', $insight) }}">{{ $insight->title }}</a><div class="mt-1"><x-admin.status :value="$insight->status ?? 'Unknown'"/></div></td>
                                            <td class="text-nowrap"><time datetime="{{ $insight->updated_at?->toAtomString() }}">{{ $insight->updated_at?->format('j M H:i') ?? 'Unknown' }}</time></td>
                                        </tr>
                                    @endforeach
                                    </tbody>
                                </table>
                            </x-admin.table-region>
                        @endif
                    </x-admin.activity-panel>
                @endif
            </div>
        @endif

        @if($auditActivity !== null || ($recruitment['pending'] ?? 0) || $unread)
            <div class="admin-activity">
                @if(($recruitment['pending'] ?? 0) || $unread)
                    <section class="card">
                        <div class="card-body">
                            <div class="admin-section-heading"><h2>Needs attention</h2></div>
                            <ul class="admin-quick-list">
                                @if($recruitment['pending'] ?? 0)
                                    <li><a href="{{ route('admin.applications.index', ['status' => 'pending']) }}"><x-admin.status :value="number_format($recruitment['pending'])" tone="pending"/> Pending applications</a></li>
                                @endif
                                @if($unread)
                                    <li><a href="{{ route('admin.notifications') }}"><x-admin.status :value="number_format($unread)" tone="info"/> Unread notifications</a></li>
                                @endif
                            </ul>
                        </div>
                    </section>
                @endif
                @if($auditActivity !== null)
                    <x-admin.activity-panel title="Recent security activity" :href="route('access.audit')">
                        @if($auditActivity->isEmpty())
                            <x-admin.empty-state icon="journal-check">No audit events recorded.</x-admin.empty-state>
                        @else
                            <x-admin.table-region label="Recent security activity">
                                <table class="table table-sm">
                                    <thead><tr><th scope="col">Event</th><th scope="col">Recorded ({{ config('app.timezone') }})</th></tr></thead>
                                    <tbody>
                                    @foreach($auditActivity as $event)
                                        <tr><td><code>{{ $event->action }}</code></td><td class="text-nowrap">{{ $event->created_at }}</td></tr>
                                    @endforeach
                                    </tbody>
                                </table>
                            </x-admin.table-region>
                        @endif
                    </x-admin.activity-panel>
                @endif
            </div>
        @endif
    </div>
</x-admin-layout>
