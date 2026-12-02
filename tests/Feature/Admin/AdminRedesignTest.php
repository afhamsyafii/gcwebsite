<?php

use App\Models\Career;
use App\Models\Contact;
use App\Models\Insight;
use App\Models\InsightCategory;
use App\Models\Notification;
use App\Models\User;
use App\Models\Visitor;
use App\Services\RbacAdministration;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

function adminRedesignRoot(): User
{
    $user = User::factory()->create();
    Artisan::call('rbac:super-admin', ['user' => $user->id, '--reviewed' => true]);

    return $user->fresh();
}

it('keeps restricted dashboard data and actions out of both dashboard aliases', function () {
    $root = adminRedesignRoot();
    $staff = User::factory()->create();
    $admin = app(RbacAdministration::class);
    $role = $admin->role($root, null, ['name' => 'Dashboard only', 'permissions' => ['dashboard.view', 'insights.create']]);
    $admin->assign($root, $staff, ['roles' => [$role->id], 'cms_access' => true, 'is_active' => true]);

    Contact::create(['full_name' => 'Private dashboard sentinel', 'email' => 'sentinel@example.test', 'phone' => '5550100', 'subject' => 'Restricted message', 'message' => 'Synthetic message']);
    $queried = [];
    DB::listen(function (QueryExecuted $event) use (&$queried) {
        if (preg_match('/\b(visitors|career_applications|contacts|insights|notifications|security_audit_logs)\b/i', $event->sql, $match)) {
            $queried[] = strtolower($match[1]);
        }
    });
    $this->actingAs($staff->fresh());
    foreach (['/dashboard', '/admin/dashboard?period=year&filter=today'] as $url) {
        $this->get($url)->assertOk()
            ->assertViewHas('analytics', fn ($value) => $value === null)
            ->assertViewHas('recruitment', fn ($value) => $value === null)
            ->assertDontSee('Private dashboard sentinel')
            ->assertDontSee('Visitor trends')
            ->assertDontSee('Recent security activity')
            ->assertDontSee('Review Applications')
            ->assertDontSee('href="'.route('admin.contacts.index').'"', false)
            ->assertDontSee('href="'.route('insights.index').'"', false)
            ->assertSee('Create Insight')
            ->assertSee('aria-current="page"', false);
    }

    expect($queried)->toBe([]);
});

it('uses bounded visitor buckets and compares applications only to a nonzero equivalent period', function () {
    $this->travelTo(now()->setDate(2026, 11, 20)->setTime(12, 0));
    $root = adminRedesignRoot();
    foreach ([now(), now()->subDays(6), now()->subYear()] as $when) {
        Visitor::create(['ip_address' => '192.0.2.44', 'visited_at' => $when]);
    }
    $job = Career::create(['uuid' => Str::uuid(), 'career_title' => 'Synthetic vacancy', 'slug' => 'synthetic-vacancy', 'career_description' => '<p>Synthetic</p>', 'status' => 'open']);
    foreach ([now()->subHour(), now()->subHours(2), now()->subDay()->subHour()] as $when) {
        DB::table('career_applications')->insert(['career_id' => $job->id, 'full_name' => 'Synthetic applicant', 'email' => 'candidate@example.test', 'created_at' => $when, 'status' => 'pending']);
    }
    $this->actingAs($root)->get('/admin/dashboard?period=7d&filter=today')->assertOk()
        ->assertViewHas('analytics', fn ($data) => $data['today'] === 1 && $data['month'] === 2 && $data['total'] === 3 && $data['values'] === [1, 0, 0, 0, 0, 0, 1])
        ->assertViewHas('recruitment', fn ($data) => $data['count'] === 2 && $data['pending'] === 3 && $data['change'] === 100.0)
        ->assertDontSee('192.0.2.44');
    $this->get('/dashboard?period%5B%5D=year&filter=unknown')->assertOk()
        ->assertViewHas('period', '7d')
        ->assertViewHas('applicationPeriod', 'all')
        ->assertViewHas('recruitment', fn ($data) => $data['change'] === null);
});

it('uses the configured reporting timezone at the UTC month and year boundaries', function () {
    expect(config('app.timezone'))->toBe('UTC');
    $root = adminRedesignRoot();
    foreach (['2026-01-01 00:00:00', '2026-12-31 23:59:59', '2027-01-01 00:00:00', '2027-01-31 23:59:59', '2027-02-01 00:00:00'] as $date) {
        Visitor::create(['ip_address' => '192.0.2.44', 'visited_at' => $date]);
    }
    $this->actingAs($root);
    $this->travelTo(now()->setDate(2027, 1, 1)->startOfDay());
    $this->get('/admin/dashboard?period=year')->assertOk()
        ->assertViewHas('analytics', fn ($data) => $data['today'] === 1 && $data['month'] === 1 && $data['year'] === 1
            && $data['labels'] === ['Jan 2027'] && $data['values'] === [1]);
    $this->travelTo(now()->setDate(2027, 2, 1)->startOfDay());
    $this->get('/admin/dashboard?period=month')->assertOk()
        ->assertViewHas('analytics', fn ($data) => $data['today'] === 1 && $data['month'] === 1 && $data['year'] === 3
            && $data['labels'] === ['1 Feb'] && $data['values'] === [1]);
});

it('preserves visibility rules for insights and notification destinations', function () {
    $root = adminRedesignRoot();
    $admin = app(RbacAdministration::class);
    $role = $admin->role($root, null, ['name' => 'Dashboard editorial reader', 'permissions' => ['dashboard.view', 'insights.view', 'contacts.view', 'notifications.view']]);
    $staff = User::factory()->create();
    $admin->assign($root, $staff, ['roles' => [$role->id], 'cms_access' => true, 'is_active' => true]);
    $category = InsightCategory::create(['name' => 'Synthetic category']);
    Insight::create(['category_id' => $category->id, 'uuid' => Str::uuid(), 'title' => 'Held editorial sentinel', 'slug' => 'held-editorial-sentinel', 'content' => '<p>Synthetic</p>', 'status' => 'draft']);
    foreach (['contact' => 'Visible notification', 'job' => 'Restricted notification'] as $type => $title) {
        Notification::create(['type' => $type, 'title' => $title, 'message' => 'Synthetic notification', 'is_read' => false]);
    }

    $this->actingAs($staff->fresh())->get('/admin/dashboard')->assertOk()
        ->assertSee('Published insights')
        ->assertSee('Visible notification')
        ->assertDontSee('Held editorial sentinel')
        ->assertDontSee('Restricted notification')
        ->assertDontSee(route('admin.notifications.markAllRead'));
});
