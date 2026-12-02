<?php

use App\Models\Client;
use App\Models\Institution;
use App\Models\Partner;
use App\Models\User;
use App\Services\Clients\ClientFiles;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Http\UploadedFile;

require dirname(__DIR__, 2).'/vendor/autoload.php';
$app = require dirname(__DIR__, 2).'/bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

$root = getenv('CLIENT_BROWSER_STORAGE');
if (getenv('APP_ENV') !== 'testing' || getenv('MAIL_MAILER') !== 'array' || getenv('DB_CONNECTION') !== 'sqlite'
    || ! str_starts_with((string) getenv('DB_DATABASE'), '/tmp/gc-phase2b-browser-client-')
    || ! preg_match('~^/tmp/gc-phase2b-browser-client-[A-Za-z0-9]+/storage/app/client-private$~D', (string) $root) || file_exists($root)
    || config('filesystems.disks.client_files.root') !== $root || Client::count() !== 0) {
    throw new RuntimeException('Isolated empty Client browser fixtures required.');
}
$staff = User::where('email', 'root@phase2b.test')->firstOrFail();
$files = app(ClientFiles::class);
$source = dirname($root, 3).'/fixture.png';
foreach (range(1, 28) as $i) {
    $image = imagecreatetruecolor(300, 150);
    imageantialias($image, true);
    imagefill($image, 0, 0, imagecolorallocate($image, 255, 255, 255));
    $brand = $i % 3;
    $color = imagecolorallocate($image, [0, 26, 13][$brand], [90, 48, 121][$brand], [200, 92, 104][$brand]);
    imagefilledellipse($image, 126, 75, 52, 52, $color);
    imagefilledrectangle($image, 155, 55, 195, 65, $color);
    imagefilledrectangle($image, 155, 74, 183, 84, $color);
    imagefilledrectangle($image, 155, 93, 175, 103, $color);
    imagepng($image, $source);
    $upload = new UploadedFile($source, 'fixture.png', null, null, true);
    $files->save($staff, $staff->auth_version, null, null, sprintf('Synthetic client %02d', $i), $upload, $i !== 28, [
        'sort_order' => $i, 'website_url' => $i % 2 === 1 ? 'https://example.test/' : null,
    ]);
}
if (count(glob($root.'/*.png')) !== 28) {
    throw new RuntimeException('Synthetic Client files were not stored in the fixture root.');
}
Institution::create(['institution_name' => 'Synthetic Institution', 'file_path' => '']);
Partner::create(['partner_name' => 'Synthetic Business Partner', 'file_path' => '']);
