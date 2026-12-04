<?php

use App\Models\Career;
use App\Models\CareerApplication;
use App\Models\Client;
use App\Models\Contact;
use App\Models\Employee;
use App\Models\Faq;
use App\Models\Insight;
use App\Models\InsightCategory;
use App\Models\Institution;
use App\Models\KnowledgeArticle;
use App\Models\KnowledgeCategory;
use App\Models\Notification;
use App\Models\Partner;
use App\Models\User;
use App\Models\Visitor;
use App\Security\Rbac;
use App\Services\RbacAdministration;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Tests\Support\AnalyticsFixture;

if (getenv('APP_ENV') !== 'testing' || getenv('DB_CONNECTION') !== 'sqlite'
    || ! str_starts_with((string) getenv('DB_DATABASE'), '/tmp/gc-phase2b-browser-admin-')
    || getenv('MAIL_MAILER') !== 'array' || getenv('QUEUE_CONNECTION') !== 'database') {
    throw new RuntimeException('Isolated synthetic admin browser environment required.');
}

require dirname(__DIR__, 2).'/vendor/autoload.php';
$app = require dirname(__DIR__, 2).'/bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();
$root = User::where('email', 'root@phase2b.test')->firstOrFail();
if (! Rbac::isSuper($root) || Visitor::exists() || Contact::exists() || CareerApplication::exists() || Insight::exists()) {
    throw new RuntimeException('Fresh synthetic modules and test administrator required.');
}

$access = app(RbacAdministration::class);
$role = $access->role($root, null, ['name' => 'Dashboard only fixture', 'permissions' => ['dashboard.view']]);
$limited = User::factory()->create([
    'name' => 'Dashboard Reviewer',
    'email' => 'dashboard-reviewer@phase2b.test',
    'password' => Hash::make('synthetic-phase2b-browser-password'),
]);
$access->assign($root, $limited, ['roles' => [$role->id], 'cms_access' => true, 'is_active' => true]);

$views = [];
for ($daysAgo = 13; $daysAgo >= 0; $daysAgo--) {
    $count = [12, 16, 13, 20, 14, 25, 19][$daysAgo % 7] + (13 - $daysAgo);
    array_push($views, ...array_fill(0, $count, now()->utc()->subDays($daysAgo)->startOfDay()));
}
AnalyticsFixture::views($views);

$category = InsightCategory::create(['name' => 'Blog']);
foreach (['Modernizing finance operations', 'A practical guide to workflow changes', 'Business technology planning', 'Managing your software rollout'] as $index => $title) {
    Insight::create(['uuid' => Str::uuid(), 'category_id' => $category->id, 'title' => $title, 'slug' => Str::slug($title),
        'status' => $index === 0 ? 'draft' : 'published', 'content' => '<p>Synthetic editorial example for admin review.</p>']);
}

$knowledge = KnowledgeCategory::create(['name' => 'Getting started', 'slug' => 'getting-started']);
KnowledgeArticle::create(['category_id' => $knowledge->id, 'title' => 'Prepare a project workspace', 'slug' => 'project-workspace', 'excerpt' => 'Set up a workspace for your project.', 'content' => '<h2>Before you begin</h2><p>Review the project requirements with your team.</p>']);
Faq::create(['category_id' => $knowledge->id, 'question' => 'How do I contact the team?', 'slug' => 'contact-the-team', 'answer' => '<p>Use the website contact form.</p>']);

$job = Career::where('slug', 'software-engineer')->firstOrFail();
foreach (['Aisha Lim' => 'pending', 'Daniel Teo' => 'approved', 'Maya Raman' => 'on-hold'] as $name => $status) {
    CareerApplication::create(['career_id' => $job->id, 'full_name' => $name,
        'email' => Str::slug($name).'@example.test', 'phone' => '5550101', 'status' => $status]);
}
foreach (['Service consultation', 'Product demonstration', 'Support enquiry'] as $index => $subject) {
    $contact = Contact::create(['full_name' => 'Synthetic Contact '.($index + 1), 'email' => 'contact@example.test',
        'phone' => '5550102', 'subject' => $subject, 'message' => 'A synthetic request for dashboard review.']);
    Notification::create(['type' => 'contact', 'title' => $subject, 'message' => 'A new website message arrived.',
        'link' => route('admin.contacts.show', $contact), 'is_read' => false]);
}

Partner::create(['partner_name' => 'Synthetic Partner', 'file_path' => 'placeholder.png']);
Client::create(['client_name' => 'Synthetic Client', 'file_path' => 'placeholder.png']);
Institution::create(['institution_name' => 'Synthetic Institute', 'file_path' => 'placeholder.png']);
Employee::create(['employee_name' => 'Synthetic Employee', 'employee_designation' => 'Operations', 'file_path' => 'placeholder.png']);
