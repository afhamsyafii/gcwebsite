<?php

use App\Models\Accomplishment;
use App\Models\CompanyDetails;
use App\Models\CorporateProfile;
use App\Models\Employee;
use App\Models\Institution;
use App\Models\Menu;
use App\Models\Partner;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

if (getenv('APP_ENV') !== 'testing' || getenv('DB_CONNECTION') !== 'sqlite'
    || ! str_starts_with((string) getenv('DB_DATABASE'), '/tmp/gc-phase2b-browser-about-')
    || getenv('MAIL_MAILER') !== 'array' || getenv('QUEUE_CONNECTION') !== 'database') {
    throw new RuntimeException('The About Us fixture requires an isolated synthetic database.');
}

require dirname(__DIR__, 2).'/vendor/autoload.php';
$app = require dirname(__DIR__, 2).'/bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();
set_exception_handler(static function (Throwable $error): void {
    fwrite(STDERR, $error->getMessage().PHP_EOL);
    exit(1);
});

$variant = $argv[1] ?? 'complete';
if (CorporateProfile::query()->exists() || Employee::query()->exists()) {
    throw new RuntimeException('Use a fresh About Us fixture database.');
}
CompanyDetails::firstOrFail()->update(['company_name' => 'Gold-Cheers Holding (M) Sdn. Bhd.', 'brand_name' => 'Digital@GC']);
$menu = Menu::create(['menu_name' => 'Synthetic navigation', 'location_name' => 'header', 'visibility' => true]);
foreach (['/' => 'Home', '/services' => 'Business Services', '/software-solutions' => 'Solutions', '/about-us' => 'About Us'] as $path => $name) {
    $menu->items()->create(['item_name' => $name, 'url' => $path, 'visibility' => true, 'sort_order' => $menu->items()->count()]);
}
if ($variant === 'empty') {
    exit;
}
if (! is_link(public_path('storage'))) {
    Artisan::call('storage:link');
}

if ($variant === 'large') {
    Partner::insert(array_map(fn ($id) => ['partner_name' => "Business directory fixture {$id}.", 'file_path' => ''], range(1, 67)));
    Institution::insert(array_map(fn ($id) => ['institution_name' => "Education directory fixture {$id}.", 'file_path' => ''], range(1, 30)));
    exit;
}

$profile = new CorporateProfile;
$profile->profile_key = CorporateProfile::KEY;
if ($variant === 'sparse') {
    $profile->vision = str_repeat('A longer synthetic vision statement for responsive wrapping. ', 18);
    $profile->introduction_image_path = 'about-fixtures/company-signage.webp';
    $profile->introduction_image_alt = 'Digital@GC company signage fixture';
    Storage::disk('public')->put($profile->introduction_image_path, file_get_contents(public_path('img/about/company-768.webp')));
    $profile->save();
    exit;
}
if ($variant === 'video') {
    $profile->show_video = true;
    $profile->video_captions = "00:00:00.000 --> 00:00:02.000\nSynthetic caption to exercise the player.";
    $profile->video_transcript = 'Synthetic transcript for browser verification.';
    $profile->save();
    Partner::create(['partner_name' => 'Single business fixture', 'file_path' => '']);
    Institution::create(['institution_name' => 'Small education fixture A', 'file_path' => '']);
    Institution::create(['institution_name' => 'Small education fixture B', 'file_path' => '']);
    Accomplishment::create(['accomplishment_name' => 'Single recognition fixture', 'desc' => 'Synthetic text-only record',
        'file_path' => '', 'award_by' => 'Example Awarding Organisation', 'award_date' => '2024-06-18']);
    exit;
}

$disk = Storage::disk('public');
$photoPath = 'about-fixtures/approved-repository-photo.jpg';
$source = imagecreatefromjpeg(public_path('img/GOLD CHEERS HOLDING0231.jpg'));
$image = imagescale($source, 1440);
unset($source);
ob_start();
imagejpeg($image, null, 84);
$disk->put($photoPath, ob_get_clean());
unset($image);
$careersPath = 'about-fixtures/repository-group-photo.jpg';
$disk->put($careersPath, file_get_contents(public_path('img/team.jpeg')));
$logoPath = 'about-fixtures/fixture-logo.png';
$disk->put($logoPath, file_get_contents(public_path('img/default-logo.png')));
$badgePath = 'about-fixtures/recognition.png';
$disk->put($badgePath, file_get_contents(public_path('img/Logo SME Corp.png')));

$profile->fill([
    'hero_eyebrow' => 'The story behind Gold-Cheers',
    'hero_heading' => "Driven by purpose.\nEmpowered by technology.",
    'hero_description' => 'Building meaningful digital experiences that empower people, transform businesses and create better possibilities for the future.',
    'hero_image_path' => $photoPath, 'hero_image_alt' => 'A group photograph from the Gold-Cheers repository',
    'introduction_heading' => 'More than technology. A partner in progress.',
    'introduction_content' => '<p>This synthetic editorial fixture shows how teams can describe their work, company identity and approach in the Corporate Profile editor.</p><p>Use the saved profile to replace this test copy with verified corporate information.</p>',
    'introduction_image_path' => $photoPath, 'introduction_image_alt' => 'Synthetic company photograph using a repository image',
    'show_video' => true, 'video_captions' => "00:00:00.000 --> 00:00:04.000\nSynthetic caption to exercise the player.",
    'video_transcript' => 'Synthetic transcript for browser verification.',
    'vision' => 'A future where technology supports businesses and communities. Test copy for the vision panel.',
    'mission' => 'Build practical digital solutions around people and their needs. Test copy for the mission panel.',
    'team_image_path' => $photoPath, 'team_image_alt' => 'Repository group photograph shown as a media fixture',
    'careers_image_path' => $careersPath, 'careers_image_alt' => 'Repository group image used to test the careers layout',
    'values' => array_map(fn ($row) => ['id' => (string) Str::uuid(), 'title' => $row[0], 'description' => $row[1], 'icon' => $row[2], 'sort_order' => $row[3], 'is_active' => $row[4]], [
        ['Innovation', 'Explore practical ways to improve the work.', 'bi bi-lightbulb', 10, true],
        ['Integrity', 'Build trust through transparent decisions.', 'bi bi-shield-check', 20, true],
        ['People First', 'Design around the people who use technology.', 'bi bi-people', 30, true],
        ['Collaboration', 'Work together across teams and disciplines.', 'bi bi-diagram-3', 40, true],
        ['Hidden fixture value', 'This stays private.', 'bi bi-diamond', 0, false],
    ]),
    'milestones' => [
        ['id' => (string) Str::uuid(), 'title' => 'Early ideas', 'date' => '2012', 'description' => 'Year-only synthetic milestone.', 'sort_order' => 0, 'is_active' => true],
        ['id' => (string) Str::uuid(), 'title' => 'Building digital capabilities', 'date' => '2017-06', 'description' => 'Month and year synthetic milestone.', 'sort_order' => 0, 'is_active' => true],
        ['id' => (string) Str::uuid(), 'title' => 'A new chapter', 'date' => '2024-08-28', 'description' => 'Exact date synthetic milestone.', 'sort_order' => 0, 'is_active' => true],
        ['id' => (string) Str::uuid(), 'title' => 'Hidden fixture milestone', 'date' => '2025', 'description' => 'This stays private.', 'sort_order' => 0, 'is_active' => false],
    ],
]);
$profile->save();
foreach (['Corporate recognition', 'Industry acknowledgement', 'Company achievement', 'Training recognition', 'Project recognition', 'Community acknowledgement'] as $index => $name) {
    Accomplishment::create(['accomplishment_name' => $index === 5 ? 'Community acknowledgement for a long synthetic programme name' : $name.' fixture',
        'desc' => $index === 5 ? str_repeat('Long synthetic description for layout verification. ', 5) : 'Synthetic recognition record',
        'file_path' => $index % 2 ? $badgePath : 'about-fixtures/missing.png', 'award_by' => 'Example Awarding Organisation',
        'award_date' => '2024-06-18', 'is_active' => true, 'sort_order' => $index]);
}
Accomplishment::create(['accomplishment_name' => 'Inactive recognition sentinel', 'desc' => 'Synthetic hidden record',
    'file_path' => $badgePath, 'award_by' => 'Example Awarding Organisation', 'award_date' => '2024-06-18', 'is_active' => false]);
for ($index = 1; $index <= 5; $index++) {
    Partner::create(['partner_name' => 'Business Partner '.$index, 'file_path' => match ($index) {
        2 => $badgePath, 3 => '', default => $logoPath
    }]);
    Institution::create(['institution_name' => 'Institution Partner '.$index, 'file_path' => match ($index) {
        1 => $badgePath, 4 => '', default => $logoPath
    }]);
}
foreach ([
    ['Avery Tan', 'Leadership fixture', true, true],
    ['Jordan Lim', 'Technology fixture', true, false],
    ['Riley Ahmad', 'Operations and Programme Management Fixture With A Long Designation', true, false],
    ['Avery Nur Elena Binti Sample Firdaus Long Name Fixture', 'Programme coordination fixture', true, false],
    ['Hidden employee fixture', 'Private fixture', false, false],
] as $order => [$name, $role, $public, $leadership]) {
    Employee::create(['employee_name' => $name, 'employee_designation' => $role, 'file_path' => 'about-fixtures/missing.png',
        'sort_order' => $order, 'is_public' => $public, 'is_leadership' => $leadership,
        'employee_instagram' => 'https://instagram.com/unapproved-fixture',
        'employee_linkedln' => 'https://www.linkedin.com/in/synthetic-fixture', 'publish_linkedin' => $leadership]);
}
