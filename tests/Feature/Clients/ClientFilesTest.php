<?php

use App\Models\Client;
use App\Models\ClientHistoricalFile;
use App\Models\Role;
use App\Models\User;
use App\Services\Clients\ClientFiles;
use App\Services\RbacAdministration;
use App\Services\Website\Administration;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

function clientPdf(string $content = 'Synthetic client material'): UploadedFile
{
    return UploadedFile::fake()->createWithContent('private-file.pdf', "%PDF-1.4\n% ".$content."\n%%EOF\n");
}

function clientWord(bool $macro): UploadedFile
{
    $path = tempnam(sys_get_temp_dir(), 'gc-client-docx-');
    $archive = new ZipArchive;
    $archive->open($path, ZipArchive::CREATE | ZipArchive::OVERWRITE);
    $type = $macro ? 'application/vnd.ms-word.document.macroEnabled.main+xml' : 'application/vnd.openxmlformats-officedocument.wordprocessingml.document.main+xml';
    $archive->addFromString('[Content_Types].xml', '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types"><Override PartName="/word/document.xml" ContentType="'.$type.'"/></Types>');
    $archive->addFromString('word/document.xml', '<document/>');
    $archive->close();
    try {
        return UploadedFile::fake()->createWithContent('synthetic.docx', file_get_contents($path));
    } finally {
        unlink($path);
    }
}

function clientActor(User $root, array $permissions): User
{
    $user = User::factory()->create();
    $role = app(RbacAdministration::class)->role($root, null, ['name' => 'Client fixture '.Str::random(10), 'permissions' => $permissions]);

    app(RbacAdministration::class)->assign($root, $user, ['roles' => [$role->id], 'cms_access' => true, 'is_active' => true]);

    return $user->fresh();
}

function saveClient(User $actor, ?Client $client = null, ?UploadedFile $file = null, bool $publish = false): Client
{
    return app(ClientFiles::class)->save($actor, $actor->auth_version, $client?->id,
        $client ? Administration::version($client) : null, 'Synthetic Client', $file ?? UploadedFile::fake()->image('logo.png'), $publish)->fresh();
}

beforeEach(function () {
    Storage::fake('client_files');
    Storage::fake('public');
    $root = User::factory()->create();
    Artisan::call('rbac:super-admin', ['user' => $root->id, '--reviewed' => true]);
    $this->clientRoot = $root->fresh();
});

it('stores files privately by default and requires both reviewed download permissions', function () {
    $this->actingAs($this->clientRoot)->post('/admin/clients', ['client_name' => 'Synthetic Client', 'file_path' => UploadedFile::fake()->image('logo.png')])->assertRedirect('/admin/clients');
    $client = Client::sole();
    $path = '/admin/clients/'.$client->id.'/document';
    expect($client->file_classification)->toBe(Client::HIDDEN_BRANDING);
    Storage::disk('client_files')->assertExists($client->file_path);
    expect(Storage::disk('public')->allFiles())->toBe([]);
    $this->get('/client-branding/'.$client->id.'/'.$client->file_path)->assertNotFound();
    $this->get('/storage/'.$client->file_path)->assertForbidden();
    $this->get($path)->assertOk()->assertHeader('Content-Type', 'application/octet-stream')
        ->assertHeader('Content-Disposition', 'attachment; filename=client-document.png')
        ->assertHeader('X-Content-Type-Options', 'nosniff')->assertHeader('Cache-Control', 'no-store, private')
        ->assertHeader('Content-Security-Policy', "sandbox; default-src 'none'")
        ->assertHeader('X-Robots-Tag', 'noindex, nofollow')->assertHeader('Referrer-Policy', 'no-referrer');
    $this->assertSame(Storage::disk('client_files')->get($client->file_path), $this->get($path)->getContent());
    $this->assertDatabaseHas('security_audit_logs', ['action' => 'client.logo_downloaded', 'subject' => 'client:'.$client->id, 'changes' => '[]']);
    $this->post('/logout')->assertRedirect();
    $this->get($path)->assertRedirect('/login');

    foreach ([['clients.view'], ['clients.download']] as $grants) {
        $this->actingAs(clientActor($this->clientRoot, $grants))->get($path)->assertForbidden();
    }
    foreach (['Administrator', 'Editor'] as $role) {
        expect(Role::findByName($role)->permissions()->whereIn('name', ['clients.download', 'clients.publish'])->exists())->toBeFalse();
    }
});

it('rechecks stale sessions and revoked scope without returning private bytes', function () {
    $client = saveClient($this->clientRoot);
    $reader = clientActor($this->clientRoot, ['clients.view', 'clients.download']);
    $url = '/admin/clients/'.$client->id.'/document';
    $this->actingAs($reader)->get($url)->assertOk();
    $this->withSession(['auth_version' => str_repeat('0', 64)])->get($url)->assertRedirect('/login');
    app(RbacAdministration::class)->assign($this->clientRoot, $reader, ['roles' => [Role::findByName('Viewer')->id], 'cms_access' => true, 'is_active' => true]);
    $this->actingAs($reader->fresh())->get($url)->assertForbidden();
});

it('serves only approved processed imagery through its record-bound route', function () {
    $editor = clientActor($this->clientRoot, ['clients.create', 'clients.update', 'clients.view']);
    $this->actingAs($editor)->post('/admin/clients', [
        'client_name' => 'Synthetic Client', 'file_path' => UploadedFile::fake()->image('logo.png'), 'publication_status' => 'published',
    ])->assertForbidden();
    $this->assertDatabaseCount('clients', 0);

    $client = saveClient($this->clientRoot, file: UploadedFile::fake()->image('logo.png', 40, 20), publish: true);
    $this->post('/logout')->assertRedirect();
    $url = route('clients.branding', [$client, $client->file_path], false);
    $this->get($url)->assertOk()->assertHeader('Content-Type', 'image/png')->assertHeader('X-Content-Type-Options', 'nosniff');
    $other = saveClient($this->clientRoot, file: UploadedFile::fake()->image('private.png'));
    $this->get(route('clients.branding', [$other, $other->file_path], false))->assertNotFound();
    $this->get(route('clients.branding', [$other, $client->file_path], false))->assertNotFound();
    $this->actingAs($this->clientRoot)->get('/admin/clients/'.$client->id.'/document')->assertNotFound();
    saveClient($this->clientRoot, $client);
    $this->get($url)->assertNotFound();
});

it('rejects unsupported, malformed, oversized and macro-enabled new attachments', function () {
    $this->actingAs($this->clientRoot);
    foreach ([
        UploadedFile::fake()->createWithContent('fake.pdf', 'Synthetic plain text, wrong MIME'),
        UploadedFile::fake()->createWithContent('broken.png', substr(UploadedFile::fake()->image('valid.png')->getContent(), 0, 26)),
        UploadedFile::fake()->create('oversize.pdf', 4097, 'application/pdf'),
        UploadedFile::fake()->createWithContent('logo.svg', '<svg xmlns="http://www.w3.org/2000/svg"/>'),
        clientWord(true),
        clientWord(false),
        clientPdf(),
        UploadedFile::fake()->createWithContent('legacy.doc', 'Synthetic legacy container'),
        'clients_files/hidden.pdf',
    ] as $file) {
        $this->postJson('/admin/clients', ['client_name' => 'Synthetic', 'file_path' => $file])->assertUnprocessable()->assertJsonValidationErrors('file_path');
    }
    $this->postJson('/admin/clients', ['client_name' => 'Synthetic', 'file_path' => clientPdf(), 'publication_status' => 'published'])
        ->assertUnprocessable()->assertJsonValidationErrors('file_path');
    $this->assertDatabaseCount('clients', 0);
    expect(Storage::disk('client_files')->allFiles())->toBe([]);
});

it('rejects malformed persisted paths, symlinks, tampered bytes and missing files', function () {
    $this->actingAs($this->clientRoot);
    $client = saveClient($this->clientRoot);
    $url = '/admin/clients/'.$client->id.'/document';
    $original = $client->file_path;
    $client->update(['file_path' => '../public/synthetic.pdf']);
    $this->get($url)->assertNotFound();
    $client->update(['file_path' => $original]);
    Storage::disk('client_files')->put($original, 'changed bytes');
    $this->get($url)->assertNotFound();
    Storage::disk('client_files')->delete($original);
    $this->get($url)->assertNotFound();
    Storage::disk('public')->put('synthetic.pdf', 'synthetic outside fixture');
    symlink(Storage::disk('public')->path('synthetic.pdf'), Storage::disk('client_files')->path($original));
    $this->get($url)->assertNotFound();
    $this->get('/admin/clients/'.$client->id.'/edit')->assertOk()->assertSee('Client logo');
    $this->assertDatabaseMissing('security_audit_logs', ['action' => 'client.logo_downloaded']);
});

it('preserves the committed file on failed storage or database writes and retires it after a successful replacement', function () {
    $client = saveClient($this->clientRoot);
    $old = $client->file_path;
    $disk = Storage::disk('client_files');
    $endpoint = '/admin/clients/'.$client->id;
    $payload = ['client_name' => 'Changed Client', '_version' => Administration::version($client)];
    $this->actingAs($this->clientRoot);
    config(['filesystems.disks.client_files.serve' => true]);
    $this->put($endpoint, $payload + ['file_path' => UploadedFile::fake()->image('replacement.png')])->assertSessionHasErrors('file_path');
    expect($client->fresh()->file_path)->toBe($old);
    $disk->assertExists($old);
    config(['filesystems.disks.client_files.serve' => false]);

    $fail = true;
    DB::connection()->beforeExecuting(function ($sql) use (&$fail) {
        if ($fail && str_starts_with(strtolower($sql), 'update "clients"')) {
            $fail = false;
            throw new RuntimeException('Synthetic persistence failure');
        }
    });
    $this->put($endpoint, $payload + ['file_path' => UploadedFile::fake()->image('replacement.png')])->assertSessionHasErrors('file_path');
    expect($client->fresh()->file_path)->toBe($old);
    expect($disk->allFiles())->toBe([$old]);
    $this->put($endpoint, $payload + ['file_path' => UploadedFile::fake()->image('replacement.png')])->assertRedirect('/admin/clients');
    $disk->assertMissing($old);
    $disk->assertExists($client->fresh()->file_path);
    $this->put($endpoint, $payload + ['file_path' => UploadedFile::fake()->image('replacement.png')])->assertConflict();
    expect($disk->allFiles())->toBe([$client->fresh()->file_path]);
});

it('retains shared references until the last deletion commits', function () {
    $client = saveClient($this->clientRoot);
    $second = $client->replicate();
    $second->client_name = 'Synthetic shared record';
    $second->save();
    $this->actingAs($this->clientRoot);
    $this->delete('/admin/clients/'.$client->id, ['_version' => Administration::version($client)])->assertRedirect('/admin/clients');
    Storage::disk('client_files')->assertExists($client->file_path);
    $this->get('/admin/clients/'.$second->id.'/document')->assertOk();
    $this->delete('/admin/clients/'.$second->id, ['_version' => Administration::version($second)])->assertRedirect('/admin/clients');
    Storage::disk('client_files')->assertMissing($client->file_path);
    $this->assertDatabaseCount('client_file_tasks', 0);
});

it('inventories shared legacy files, blocks old URLs, and performs idempotent reviewed private migration', function () {
    $path = 'clients_files/legacy.png';
    $first = Client::create(['client_name' => 'Synthetic legacy A', 'file_path' => $path]);
    $second = Client::create(['client_name' => 'Synthetic legacy B', 'file_path' => $path]);
    $bytes = UploadedFile::fake()->image('old.png')->getContent();
    Storage::disk('public')->put($path, $bytes);
    $this->actingAs($this->clientRoot)->get('/admin/clients')->assertOk()->assertSee('Awaiting logo')->assertDontSee($path);
    $this->get('/storage/'.$path)->assertNotFound();
    $this->get('/storage/CLIENTS_FILES/legacy.png')->assertNotFound();
    $this->get('/admin/clients/'.$first->id.'/document')->assertNotFound();
    $this->artisan('clients:migrate-files', ['--limit' => 1])->expectsOutputToContain('ready-private legacy-references=2')->assertSuccessful();
    expect($first->fresh()->file_classification)->toBeNull();
    expect(Storage::disk('client_files')->allFiles())->toBe([]);
    $this->artisan('clients:migrate-files', ['--apply' => true])->assertFailed();
    $this->artisan('clients:migrate-files', ['--apply' => true, '--reviewed' => true, '--limit' => 1])->expectsOutputToContain('migrated-private legacy-references=2')->assertSuccessful();
    expect($second->fresh()->file_classification)->toBeNull();
    $this->artisan('clients:migrate-files', ['--apply' => true, '--reviewed' => true])->expectsOutputToContain('Apply processed 1')->assertSuccessful();
    $this->artisan('clients:migrate-files', ['--apply' => true, '--reviewed' => true])->expectsOutputToContain('Apply processed 0')->assertSuccessful();
    expect($first->fresh()->file_classification)->toBe(Client::PRIVATE_FILE);
    expect($second->fresh()->file_classification)->toBe(Client::PRIVATE_FILE);
    expect($first->fresh()->file_path)->not->toBe($second->fresh()->file_path);
    expect(Storage::disk('client_files')->get($first->fresh()->file_path))->toBe($bytes);
    Storage::disk('public')->assertExists($path);
    $this->get('/storage/'.$path)->assertNotFound();
    $this->get('/admin/clients/'.$first->id.'/document')->assertOk();
    $this->get(route('clients.branding', [$first, $first->fresh()->file_path], false))->assertNotFound();
});

it('surfaces missing, unsafe and checksum-changed legacy sources without adopting them', function () {
    $missing = Client::create(['client_name' => 'Synthetic missing', 'file_path' => 'clients_files/missing.pdf']);
    Client::create(['client_name' => 'Synthetic unsafe', 'file_path' => 'clients_files/../escape.pdf']);
    $target = Client::create(['client_name' => 'Synthetic changing', 'file_path' => 'clients_files/changing.pdf']);
    Storage::disk('public')->put($target->file_path, clientPdf()->getContent());
    $this->artisan('clients:migrate-files')->expectsOutputToContain('missing-source')->expectsOutputToContain('unsafe-source')->assertFailed();
    $alter = true;
    DB::connection()->beforeExecuting(function ($sql) use ($target, &$alter) {
        if ($alter && str_starts_with(strtolower($sql), 'insert into "client_file_tasks"')) {
            $alter = false;
            Storage::disk('public')->put($target->file_path, clientPdf('updated legacy bytes')->getContent());
        }
    });
    $this->artisan('clients:migrate-files', ['--after-id' => $missing->id + 1, '--apply' => true, '--reviewed' => true])
        ->expectsOutputToContain('source-checksum-changed')->assertFailed();
    expect($target->fresh()->file_classification)->toBeNull();
    expect(Storage::disk('client_files')->allFiles())->toBe([]);
    Storage::disk('public')->assertExists($target->file_path);
});

it('recovers interrupted private stages without touching recent, adopted or legacy bytes and guards rollback', function () {
    $files = app(ClientFiles::class);
    $stage = $files->stage(clientPdf()->getContent(), 'pdf');
    $recent = $files->stage(clientPdf()->getContent(), 'pdf');
    DB::table('client_file_tasks')->where('path', $stage['path'])->update(['created_at' => now()->subHours(2)]);
    $active = saveClient($this->clientRoot);
    Storage::disk('public')->put('clients_files/legacy.pdf', clientPdf()->getContent());
    $this->artisan('clients:cleanup-files')->expectsOutputToContain('pending')->assertSuccessful();
    Storage::disk('client_files')->assertExists($stage['path']);
    $this->artisan('clients:cleanup-files', ['--apply' => true, '--reviewed' => true])->expectsOutputToContain('retired')->assertSuccessful();
    Storage::disk('client_files')->assertMissing($stage['path']);
    Storage::disk('client_files')->assertExists([$active->file_path, $recent['path']]);
    Storage::disk('public')->assertExists('clients_files/legacy.pdf');
    $migration = require database_path('migrations/2026_12_01_000002_classify_client_files.php');
    expect(fn () => $migration->down())->toThrow(RuntimeException::class);
    $this->assertDatabaseHas('clients', ['id' => $active->id, 'file_classification' => Client::HIDDEN_BRANDING]);
});

it('updates details and changes logo publication in place with fresh permission and version checks', function () {
    $client = saveClient($this->clientRoot);
    $original = $client->file_path;
    $public = route('clients.branding', [$client, $original]);
    $endpoint = route('clients.update', $client);
    $payload = ['client_name' => 'Edited synthetic client', '_version' => Administration::version($client)];
    $editor = clientActor($this->clientRoot, ['clients.update', 'clients.view', 'clients.delete']);
    $this->actingAs($editor)->put($endpoint, $payload + ['publication_status' => 'published'])->assertForbidden();
    foreach (['javascript:alert(0)', '//example.com', 'ftp://example.com', 'https://example.com@elsewhere.test'] as $unsafe) {
        $this->putJson($endpoint, $payload + ['website_url' => $unsafe])->assertUnprocessable()->assertJsonValidationErrors('website_url');
    }
    $this->put($endpoint, $payload + ['website_url' => 'https://example.com', 'sort_order' => 9])->assertRedirect('/admin/clients');
    $client->refresh();
    expect($client->file_path)->toBe($original)->and($client->sort_order)->toBe(9)->and($client->website_url)->toBe('https://example.com');
    $publish = ['client_name' => $client->client_name, '_version' => Administration::version($client), 'publication_status' => 'published'];
    $this->actingAs($this->clientRoot)->put($endpoint, $publish)->assertRedirect('/admin/clients');
    $this->get($public)->assertOk()->assertHeader('Cache-Control', 'no-store, private');
    $this->put($endpoint, array_replace($publish, ['publication_status' => 'hidden']))->assertConflict();
    $edit = ['client_name' => $client->client_name, '_version' => Administration::version($client->fresh())];
    $this->actingAs($editor)->put($endpoint, $edit)->assertForbidden();
    $this->put($endpoint, $edit + ['publication_status' => 'hidden'])->assertForbidden();
    $this->delete(route('clients.destroy', $client), $edit)->assertForbidden();
    $this->actingAs($this->clientRoot)->put($endpoint, $edit + ['publication_status' => 'hidden'])->assertRedirect('/admin/clients');
    $this->get($public)->assertNotFound();
    Storage::disk('client_files')->assertExists($original);
    $this->get(route('clients.logo-preview', $client))->assertOk();
});

it('retains historical documents after replacement or deletion and separates their authorised retrieval', function () {
    $legacy = Client::create(['client_name' => 'Historical company', 'file_path' => 'clients_files/historical.pdf']);
    $bytes = clientPdf()->getContent();
    $legacy->refresh();
    Storage::disk('public')->put($legacy->file_path, $bytes);
    $this->actingAs($this->clientRoot)->put(route('clients.update', $legacy), [
        'client_name' => $legacy->client_name, '_version' => Administration::version($legacy), 'publication_status' => 'published',
    ])->assertSessionHasErrors('file_path');
    $this->get(route('clients.logo-preview', $legacy))->assertNotFound();
    $replacement = saveClient($this->clientRoot, $legacy);
    $archive = ClientHistoricalFile::sole();
    expect($archive->file_path)->toBe($legacy->file_path);
    $this->artisan('clients:migrate-files', ['--history' => true, '--apply' => true, '--reviewed' => true])->assertSuccessful();
    $url = route('clients.history.download', $archive);
    $this->get($url)->assertOk()->assertHeader('Content-Disposition', 'attachment; filename=client-document.pdf')->assertSee('Synthetic client material');
    $this->get('/storage/'.$legacy->file_path)->assertNotFound();
    $this->actingAs(clientActor($this->clientRoot, ['clients.view']))->get($url)->assertForbidden();
    $this->actingAs($this->clientRoot)->delete(route('clients.destroy', $replacement), ['_version' => Administration::version($replacement)])->assertRedirect();
    Storage::disk('client_files')->assertMissing($replacement->file_path);
    $this->get($url)->assertOk();
    $this->assertDatabaseHas('security_audit_logs', ['action' => 'client.document_downloaded', 'subject' => 'client:'.$legacy->id]);
});

it('selects eligible sorted logos only on the services catalogue and bounds its continuation', function () {
    $this->get('/services')->assertOk()->assertDontSee('Who we have served.');
    $this->get('/services?client_logos[]=invalid')->assertNotFound();
    $this->get('/services?client_logos='.base64_encode('{"sort_order":4}'))->assertNotFound();
    $first = saveClient($this->clientRoot, publish: true);
    $first->forceFill(['client_name' => 'Catalogue singleton', 'sort_order' => 12, 'website_url' => 'https://example.com/'])->save();
    $this->get('/services')->assertOk()->assertSee('Catalogue singleton')->assertSee('href="https://example.com/"', false)->assertDontSee('data-client-next', false);
    $this->get('/')->assertOk()->assertDontSee('Catalogue singleton');
    $this->get('/about-us')->assertOk()->assertDontSee('Catalogue singleton');
    $hidden = saveClient($this->clientRoot);
    $hidden->update(['client_name' => 'Hidden synthetic brand']);
    $corrupt = saveClient($this->clientRoot, publish: true);
    $corrupt->update(['client_name' => 'Corrupt synthetic brand']);
    Storage::disk('client_files')->put($corrupt->file_path, 'tampered');
    $missing = saveClient($this->clientRoot, publish: true);
    $missing->update(['client_name' => 'Missing synthetic brand']);
    Storage::disk('client_files')->delete($missing->file_path);
    foreach (range(1, 24) as $i) {
        $copy = $first->replicate();
        $copy->forceFill(['client_name' => 'Catalogue entry '.$i, 'sort_order' => $i, 'website_url' => 'javascript:void(0)'])->save();
    }
    $this->get('/services')->assertOk()->assertSeeInOrder(['Catalogue entry 1', 'Catalogue singleton', 'Catalogue entry 12'])
        ->assertSee('More client logos')->assertDontSee('Hidden synthetic brand')->assertDontSee('Corrupt synthetic brand')
        ->assertDontSee('Missing synthetic brand')->assertDontSee('javascript:void(0)');
    $next = app(ClientFiles::class)->catalogue()['clientLogoNext'];
    $this->get($next)->assertOk()->assertSee('Catalogue entry 24')->assertSee('Previous client page')->assertDontSee('Catalogue singleton');
});

it('links upload requirements and server validation to the same accessible control', function () {
    $this->actingAs($this->clientRoot)->from(route('clients.create'))
        ->post(route('clients.store'), ['client_name' => 'Synthetic client', 'file_path' => clientPdf()])
        ->assertRedirect(route('clients.create'))
        ->assertSessionHasErrors('file_path');

    $this->get(route('clients.create'))->assertOk()
        ->assertSee('aria-describedby="file_path-help file_path-error"', false)
        ->assertSee('aria-invalid="true"', false)
        ->assertSee('id="file_path-help"', false)
        ->assertSee('id="file_path-error"', false)
        ->assertSee('accept=".jpg,.jpeg,.png"', false)
        ->assertSee('Maximum 4 MB')
        ->assertSee('Recommended 600 × 300 px');
});
