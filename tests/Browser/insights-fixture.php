<?php

use App\Models\Insight;
use App\Models\InsightCategory;
use App\Models\InsightTag;
use App\Models\User;
use App\Security\Rbac;
use App\Services\CmsPublishing;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Storage;

if (getenv('APP_ENV') !== 'testing' || getenv('DB_CONNECTION') !== 'sqlite' || ! str_starts_with((string) getenv('DB_DATABASE'), '/tmp/gc-phase2b-browser-') || getenv('MAIL_MAILER') !== 'array' || getenv('QUEUE_CONNECTION') !== 'database') {
    throw new RuntimeException('Isolated synthetic Insights browser environment required.');
}
require dirname(__DIR__, 2).'/vendor/autoload.php';
$app = require dirname(__DIR__, 2).'/bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();
$root = User::where('email', 'root@phase2b.test')->firstOrFail();
if (! Rbac::isSuper($root)) {
    throw new RuntimeException('Synthetic root required.');
}
if (($argv[1] ?? '') === '--counters') {
    echo Insight::whereIn('slug', ['gold-cheers-grows-together', 'browser-cms-news'])->pluck('view_count', 'slug')->toJson();
    exit;
}
// A clean CI checkout has no ignored public/storage symlink. Prepare the
// standard Laravel public-image mapping only inside this guarded test fixture.
if (! file_exists(public_path('storage')) && ! is_link(public_path('storage'))) {
    Artisan::call('storage:link');
}
if (Insight::exists()) {
    throw new RuntimeException('Fresh synthetic Insights module required.');
}
$c = InsightCategory::create(['name' => 'Company News']);
$other = InsightCategory::create(['name' => 'Technology']);
$tag = InsightTag::create(['name' => 'Digital Business']);
$save = function (string $title, int $category, string $status = 'published') use ($root, $tag) {
    return app(CmsPublishing::class)->insight($root, $root->auth_version, null, ['title' => $title, 'category_id' => $category, 'author' => 'Gold-Cheers Editorial Team', 'content' => '<h2>Moving business forward</h2><p>Practical technology and company news for our community.</p><ul><li>Collaboration</li><li>Digital progress</li></ul>', 'status' => $status, 'tags' => [$tag->id]]);
};
$variant = $argv[1] ?? 'complete';
if ($variant === 'empty') {
    exit;
}
$photo = function (string $name, string $asset): string {
    // Derive bounded fixture images from existing repository assets.
    $source = imagecreatefromstring(file_get_contents(public_path('img/'.$asset)));
    $scaled = imagescale($source, min(imagesx($source), 1440));
    ob_start();
    imagejpeg($scaled, null, 83);
    $path = 'insights/'.$name.'.jpg';
    Storage::disk('public')->put($path, ob_get_clean());

    return $path;
};
$lead = $save('Gold-Cheers grows together', $c->id);
$lead->update([
    'published_at' => now()->subDay(), 'meta_title' => 'Existing Company News SEO', 'meta_description' => 'Existing company news description.',
    'featured_image' => $photo('synthetic-gold-cheers-news', 'team.jpeg'),
    'content' => '<p>Explore how practical digital tools help teams coordinate their work and create better experiences for their customers. This newsroom example uses synthetic editorial copy for visual review.</p>'
        .'<h2>Moving business forward</h2><p>Start with the work people need to do every day. Understand which steps take the longest and which decisions need better information. Clear priorities give teams a better starting point for choosing tools and measuring the outcome.</p>'
        .'<p>Bring people from different teams together before deciding what to change. Their experiences can surface problems that are difficult to see from a single department. Share the questions openly and return to them as the work progresses.</p>'
        .'<h2>Building practical digital capability</h2><p>Make improvements in a sequence that teams can support. Begin with a specific workflow and write down how the team will tell whether it has improved. A manageable pilot gives teams a chance to try new approaches and learn together.</p>'
        .'<blockquote>Understand the outcome that matters before deciding which tool to use.</blockquote>'
        .'<h3>Planning the next step</h3><p>Document what worked, what needs improvement and who will take responsibility for the next steps. Give people time to practise new routines and ask questions. Keep the process simple enough for colleagues to improve it as their work changes.</p>'
        .'<p>Review the results together and share practical examples. Use feedback to decide which changes should continue and which should be adapted.</p>',
]);
if ($variant === 'single') {
    exit;
}

$titles = [
    'Building stronger digital partnerships', 'Simplifying everyday operations', 'Making technology more accessible',
    'Understanding electronic invoicing', 'Supporting small business growth', 'Building smarter digital experiences',
    'Making workflows easier to manage', 'Helping teams share information', 'Practical steps for digital adoption',
    'Building the skills to support growth', 'Planning connected business systems', 'Working together on new ideas',
];
$media = [
    'GOLD CHEERS HOLDING0231.jpg', 'photo-1498050108023-c5249f4df085.jpg', 'execution.png',
    'planning.png', 'service.png', 'photo-1451187580459-43490279c0fa.jpg', 'architecture.png',
    'optimize.png', 'team.jpeg',
];
foreach ($titles as $index => $title) {
    $article = $save($title, $index < 4 && $index % 2 ? $other->id : $c->id);
    $article->update([
        'published_at' => now()->subDays($index + 2),
        'featured_image' => isset($media[$index]) ? $photo('synthetic-news-'.($index + 1), $media[$index]) : null,
    ]);
    if ($title === 'Planning connected business systems') {
        $article->update(['content' => '<table style="width: 1400px"><caption>Example data</caption><tr><th scope="col">System</th><td>Example</td></tr></table><pre><code>'.str_repeat('example_value ', 80).'</code></pre>']);
    }
}
$save('Technology perspective', $other->id)->update(['published_at' => now()->subDays(20)]);
$save('Private draft sentinel', $c->id, 'draft');
$save('Archived story sentinel', $c->id, 'archived');
$save('Future story sentinel', $c->id)->update(['published_at' => now()->addYear()]);
echo "Synthetic isolated Insights prepared.\n";
