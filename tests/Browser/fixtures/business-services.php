<?php

use App\Models\CompanyDetails;
use App\Models\Faq;
use App\Models\KnowledgeCategory;
use App\Models\Menu;
use App\Models\Service;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

if (getenv('APP_ENV') !== 'testing' || getenv('DB_CONNECTION') !== 'sqlite' || ! str_starts_with((string) getenv('DB_DATABASE'), '/tmp/gc-phase2b-browser-') || getenv('MAIL_MAILER') !== 'array') {
    throw new RuntimeException('An isolated synthetic browser environment is required.');
}

require dirname(__DIR__, 3).'/vendor/autoload.php';
$app = require dirname(__DIR__, 3).'/bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

if (Service::exists()) {
    throw new RuntimeException('The synthetic service catalogue must be empty.');
}

if (! is_link(public_path('storage'))) {
    Artisan::call('storage:link');
}
CompanyDetails::first()->update(['company_name' => 'Gold-Cheers | Synthetic fixture', 'email' => 'services@example.test', 'phone' => '+60 12-3456789']);

foreach (['header', 'footer'] as $location) {
    $menu = Menu::firstOrCreate(['location_name' => $location], ['menu_name' => 'Synthetic services navigation', 'visibility' => true]);
    foreach (['/' => 'Home', '/services' => 'Business Services', '/software-solutions' => 'Software Solutions', '/insights' => 'Insights'] as $path => $label) {
        $menu->items()->create(['item_name' => $label, 'url' => $path, 'visibility' => true, 'sort_order' => $menu->items()->count()]);
    }
}

$examples = [
    ['software-development', 'Software Development', 'Build dependable digital products and integrations around the way your teams work.', 'code-slash', 'planning.png'],
    ['technology-advisory', 'Technology Advisory', 'Set a clear direction for your technology investments, from early discovery to a practical implementation plan.', 'compass', 'service.png'],
    ['platform-integration', 'Platform Integration', 'Connect systems and streamline the flow of information across your organisation.', 'diagram-3', 'execution.png'],
    ['digital-enablement', 'Digital Enablement for Operations, Reporting and Cross-Functional Teams', 'Give teams the skills and guidance to adopt new tools. Use practical training, documentation and handover plans that account for different responsibilities across operations, reporting and customer service.', 'mortarboard', null],
];
$overview = '<p>Work with us to turn an operational need into a clear software plan. We start by understanding the people, systems and information involved, then build the solution in manageable stages.</p><p>From an internal workflow to a customer-facing product, the scope follows what your organisation needs.</p><h2>Typical project inputs</h2><table><caption>Information that helps discovery</caption><thead><tr><th scope="col">Input</th><th scope="col">Why it matters</th></tr></thead><tbody><tr><td>Current process</td><td>Shows where work slows down</td></tr><tr><td>Existing systems</td><td>Clarifies integration needs</td></tr></tbody></table>';

foreach ($examples as [$slug, $name, $description, $icon, $source]) {
    $storage = $source ? 'service_images/'.$source : '';
    if ($source) {
        Storage::disk('public')->put($storage, file_get_contents(public_path('img/'.$source)));
    }
    $service = Service::create([
        'service_slug' => $slug, 'service_title' => $name, 'service_desc' => $description,
        'service_icon' => 'bi bi-'.$icon, 'file_path' => $storage,
        'service_content' => $slug === 'software-development' ? $overview : '<p>'.$description.'</p>',
    ]);

    if ($slug !== 'software-development' || ! Schema::hasTable('service_sections')) {
        continue;
    }

    $service->update(['hero_tagline' => 'Software built around the work you do.']);
    $sections = [
        'capability' => [
            ['Application development', 'Build web and internal applications for specific operational needs.', 'bi bi-window'],
            ['Systems integration', 'Design connections that make information available across tools.', 'bi bi-diagram-3'],
            ['Workflow automation', 'Reduce repetitive handoffs and centralise routine work.', 'bi bi-arrow-repeat'],
            ['Modernisation', 'Assess existing applications and plan a practical transition.', 'bi bi-boxes'],
        ],
        'benefit' => [
            ['Clearer workflows', 'Make responsibilities and handoffs visible.'],
            ['Connected information', 'Bring relevant data together where teams work.'],
            ['A plan for change', 'Identify the parts of the system that should evolve as needs change.'],
        ],
        'process' => [
            ['Discover', 'Review current processes and agree on the problem to solve.'],
            ['Design', 'Define flows and validate the scope with the people who will use them.'],
            ['Deliver', 'Build and review the solution in stages.'],
            ['Support', 'Hand over the solution and agree how to handle future changes.'],
        ],
    ];
    foreach ($sections as $kind => $rows) {
        foreach ($rows as $index => [$title, $description]) {
            $service->sections()->create(['kind' => $kind, 'title' => $title, 'description' => $description, 'icon' => $rows[$index][2] ?? null, 'sort_order' => $index]);
        }
    }
    $category = KnowledgeCategory::create(['name' => 'Synthetic project FAQs', 'slug' => 'synthetic-project-faqs']);
    $faq = Faq::create([
        'category_id' => $category->id, 'question' => 'What should we bring to the first consultation?',
        'slug' => 'first-consultation', 'answer' => '<p>A short description of the workflow and the people who use it is a useful starting point.</p>',
        'status' => 'published', 'published_at' => now()->subDay(),
    ]);
    Faq::create([
        'category_id' => $category->id, 'service_id' => $service->id, 'question' => 'Synthetic draft FAQ',
        'slug' => 'synthetic-draft-faq', 'answer' => '<p>Private draft answer.</p>',
    ]);
    $service->linkedFaqs()->attach($faq);
}

echo "Synthetic Business Services fixture ready.\n";
