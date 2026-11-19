<?php

use App\Models\PageGroup;
use App\Models\User;
use App\Security\Rbac;
use App\Services\CmsPublishing;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Http\UploadedFile;

try {
    if (getenv('APP_ENV') !== 'testing' || getenv('DB_CONNECTION') !== 'sqlite' || ! str_starts_with((string) getenv('DB_DATABASE'), '/tmp/gc-phase2b-browser-') || getenv('MAIL_MAILER') !== 'array') {
        throw new RuntimeException('Isolated synthetic browser environment required.');
    }
    require dirname(__DIR__, 2).'/vendor/autoload.php';
    $app = require dirname(__DIR__, 2).'/bootstrap/app.php';
    $app->make(Kernel::class)->bootstrap();
    $root = User::where('email', 'root@phase2b.test')->firstOrFail();
    if (! Rbac::isSuper($root)) {
        throw new RuntimeException('Synthetic reviewed root required.');
    }
    $group = PageGroup::create(['group_name' => 'Isolation fixture', 'slug' => 'isolation-fixture']);
    $temporary = tempnam(sys_get_temp_dir(), 'gc-sandbox-fixture-');
    try {
        $zip = new ZipArchive;
        if ($zip->open($temporary, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            throw new RuntimeException('Cannot prepare synthetic ZIP.');
        }
        $zip->addFromString('index.html', '<!doctype html><html><head><link rel="stylesheet" href="assets/site.css"></head><body><h1 id="fixture">Isolated local site</h1><script src="assets/site.js"></script></body></html>');
        $zip->addFromString('assets/site.css', '#fixture{color:rgb(12,34,56)}');
        $zip->addFromString('assets/site.js', <<<'JS'
const state=document.documentElement.dataset;
state.scriptLoaded='yes';
try { parent.document.body.setAttribute('data-custom-page-escape','unexpected'); state.parentAccess='allowed'; } catch { state.parentAccess='blocked'; }
try { document.cookie; state.cookieAccess='allowed'; } catch { state.cookieAccess='blocked'; }
fetch('/sandbox-network-probe').then(()=>state.networkAccess='allowed').catch(()=>state.networkAccess='blocked');
JS);
        $zip->close();
        $file = new UploadedFile($temporary, 'fixture.zip', 'application/zip', null, true);
        app(CmsPublishing::class)->page($root, $root->auth_version, null, ['page_name' => 'Isolated site', 'page_group_id' => $group->id, 'page_type' => 'static', 'is_active' => true], null, $file);
    } finally {
        if (is_file($temporary)) {
            unlink($temporary);
        }
    }
    echo "Synthetic isolated static page prepared.\n";
    exit(0);
} catch (Throwable $error) {
    fwrite(STDERR, 'Custom-page browser fixture failed: '.get_class($error)."\n");
    exit(1);
}
