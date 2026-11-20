<?php

use App\Models\Insight;
use App\Models\InsightCategory;
use App\Models\InsightTag;
use App\Models\User;
use App\Security\Rbac;
use App\Services\CmsPublishing;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Artisan;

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
$save = function (string $title, int $category, string $status = 'published', ?UploadedFile $image = null) use ($root, $tag) {
    return app(CmsPublishing::class)->insight($root, $root->auth_version, null, ['title' => $title, 'category_id' => $category, 'author' => 'Gold-Cheers Editorial Team', 'content' => '<h2>Moving business forward</h2><p>Practical technology and company news for our community.</p><ul><li>Collaboration</li><li>Digital progress</li></ul>', 'status' => $status, 'tags' => [$tag->id]], $image);
};
// Keep extension/MIME consistent with these known repository image bytes.
$image = UploadedFile::fake()->createWithContent('synthetic-news.png', file_get_contents(public_path('img/ctabg.png')));
$lead = $save('Gold-Cheers grows together', $c->id, 'published', $image);
$lead->update(['published_at' => now()->subDay(), 'meta_title' => 'Existing Company News SEO', 'meta_description' => 'Existing company news description.']);
for ($i = 1; $i <= 12; $i++) {
    $save('Company milestone '.str_pad((string) $i, 2, '0', STR_PAD_LEFT), $c->id)->update(['published_at' => now()->subDays($i + 1)]);
}
$save('Technology perspective', $other->id)->update(['published_at' => now()->subDays(20)]);
$save('Private draft sentinel', $c->id, 'draft');
$save('Archived story sentinel', $c->id, 'archived');
$save('Future story sentinel', $c->id)->update(['published_at' => now()->addYear()]);
echo "Synthetic isolated Insights prepared.\n";
