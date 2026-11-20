<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CareerApplication;
use App\Models\Contact;
use App\Models\Insight;
use App\Models\Notification;
use App\Models\Visitor;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class DashboardController extends Controller
{
    private const PERIODS = [
        'today' => 'Today',
        '7d' => 'Last 7 days',
        '30d' => 'Last 30 days',
        'month' => 'This month',
        'year' => 'This year',
    ];

    public function index(Request $request): View
    {
        $now = now()->toImmutable();
        $today = $now->startOfDay();
        $period = $this->period($request->query('period'), '7d');
        $applicationPeriod = $this->period($request->query('filter'), 'all');

        $analytics = Gate::allows('analytics.view') ? $this->analytics($today, $period) : null;
        $insights = Gate::allows('insights.view') ? $this->insights() : null;
        $recruitment = Gate::allows('applications.view') ? $this->recruitment($now, $applicationPeriod) : null;
        $messages = Gate::allows('contacts.view')
            ? Contact::latest('created_at')->latest('id')->limit(5)->get(['id', 'full_name', 'subject', 'created_at'])
            : null;
        $unread = Gate::allows('notifications.view')
            ? Notification::visibleTo($request->user())->where('is_read', false)->count()
            : null;

        return view('admin.dashboard', [
            'staff' => $request->user(),
            'today' => $today,
            'greeting' => match (true) {
                $now->hour < 12 => 'Good morning',
                $now->hour < 18 => 'Good afternoon',
                default => 'Good evening',
            },
            'period' => $period,
            'periods' => self::PERIODS,
            'applicationPeriod' => $applicationPeriod,
            'applicationPeriods' => ['all' => 'All time'] + self::PERIODS,
            'analytics' => $analytics,
            'insights' => $insights,
            'recruitment' => $recruitment,
            'messages' => $messages,
            'unread' => $unread,
            'quickActions' => $this->quickActions(),
            'auditActivity' => Gate::allows('audit.view')
                ? DB::table('security_audit_logs')->latest('id')->limit(5)->get(['action', 'created_at'])
                : null,
        ]);
    }

    private function period(mixed $value, string $default): string
    {
        return is_string($value) && array_key_exists($value, self::PERIODS) ? $value : $default;
    }

    private function periodStart(CarbonImmutable $today, string $period): CarbonImmutable
    {
        return match ($period) {
            'today' => $today,
            'month' => $today->startOfMonth(),
            'year' => $today->startOfYear(),
            '30d' => $today->subDays(29),
            default => $today->subDays(6),
        };
    }

    private function analytics(CarbonImmutable $today, string $period): array
    {
        $end = $today->addDay();
        $counts = Visitor::query()->selectRaw(
            'COUNT(*) AS total,
             SUM(CASE WHEN visited_at >= ? AND visited_at < ? THEN 1 ELSE 0 END) AS today_count,
             SUM(CASE WHEN visited_at >= ? AND visited_at < ? THEN 1 ELSE 0 END) AS month_count,
             SUM(CASE WHEN visited_at >= ? AND visited_at < ? THEN 1 ELSE 0 END) AS year_count',
            [$today, $end, $today->startOfMonth(), $end, $today->startOfYear(), $end],
        )->toBase()->first();

        $start = $this->periodStart($today, $period);
        // SQL date functions are supported by both the production engine and SQLite.
        // Keep the date expression out of the range predicate.
        $daily = Visitor::query()->where('visited_at', '>=', $start)->where('visited_at', '<', $end)
            ->selectRaw('DATE(visited_at) AS bucket, COUNT(*) AS visits')
            ->groupByRaw('DATE(visited_at)')->toBase()->pluck('visits', 'bucket');

        $buckets = [];
        for ($day = $start; $day < $end; $day = $day->addDay()) {
            $label = $period === 'year' ? $day->format('M Y') : $day->format('j M');
            $buckets[$label] = ($buckets[$label] ?? 0) + (int) $daily->get($day->toDateString(), 0);
        }

        return [
            'today' => (int) $counts->today_count,
            'month' => (int) $counts->month_count,
            'year' => (int) $counts->year_count,
            'total' => (int) $counts->total,
            'labels' => array_keys($buckets),
            'values' => array_values($buckets),
        ];
    }

    private function insights(): array
    {
        $canEdit = Gate::allows('insights.update');
        $visible = $canEdit ? Insight::query() : Insight::published();

        return [
            'total' => (clone $visible)->count(),
            'label' => $canEdit ? 'Insights' : 'Published insights',
            'canEdit' => $canEdit,
            'canPublish' => $canEdit && Gate::allows('insights.publish'),
            'blog' => (clone $visible)->whereHas('category', fn ($query) => $query->whereRaw('LOWER(name) = ?', ['blog']))->count(),
            'event' => (clone $visible)->whereHas('category', fn ($query) => $query->whereRaw('LOWER(name) = ?', ['event']))->count(),
            'recent' => $visible->latest('updated_at')->latest('id')->limit(5)->get(['id', 'title', 'status', 'updated_at']),
        ];
    }

    private function recruitment(CarbonImmutable $now, string $period): array
    {
        $applications = CareerApplication::query();
        $start = $this->periodStart($now->startOfDay(), $period);
        if ($period !== 'all') {
            $applications->whereBetween('created_at', [$start, $now]);
        }

        $count = $applications->count();
        $change = null;
        if (in_array($period, ['today', '7d', '30d'], true)) {
            $previousStart = $start->subDays(match ($period) {
                'today' => 1,
                '7d' => 7,
                '30d' => 30,
            });
            $previousEnd = $previousStart->addSeconds((int) $start->diffInSeconds($now));
            $previous = CareerApplication::whereBetween('created_at', [$previousStart, $previousEnd])->count();
            $change = $previous > 0 ? round(($count - $previous) * 100 / $previous, 1) : null;
        }

        return [
            'count' => $count,
            'change' => $change,
            'pending' => CareerApplication::where('status', CareerApplication::STATUS_PENDING)->count(),
            'recent' => CareerApplication::with('career:id,career_title')->latest('created_at')->latest('id')->limit(5)
                ->get(['id', 'career_id', 'full_name', 'status', 'created_at']),
        ];
    }

    private function quickActions(): array
    {
        $links = [
            ['Create Insight', 'pencil-square', 'insights.create', 'insights.create'],
            ['Create Knowledge Article', 'file-earmark-plus', 'knowledge.admin.articles.create', 'knowledge.create'],
            ['Review Messages', 'envelope', 'admin.contacts.index', 'contacts.view'],
            ['Review Applications', 'person-lines-fill', 'admin.applications.index', 'applications.view'],
            ['Manage Users', 'people', 'users.index', 'users.view'],
            ['Add FAQ', 'question-circle', 'faq.admin.create', 'faqs.create'],
            ['Add Job Vacancy', 'briefcase', 'careers.create', 'careers.create'],
            ['Manage Services', 'grid', 'services.index', 'services.view'],
            ['Open SEO Settings', 'search', 'seo.settings', 'settings.view'],
        ];

        return array_filter($links, fn (array $link) => Gate::allows($link[3]));
    }
}
