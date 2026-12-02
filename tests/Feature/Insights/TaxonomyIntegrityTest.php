<?php

use App\Models\Insight;
use App\Models\InsightCategory;
use App\Models\InsightTag;
use App\Models\User;
use App\Security\Rbac;
use App\Services\CmsPublishing;
use App\Services\RbacAdministration;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

function taxonomyRoot(): User
{
    $user = User::factory()->create();
    Artisan::call('rbac:super-admin', ['user' => $user->id, '--reviewed' => true]);

    return $user->refresh();
}

function taxonomyArticle(InsightCategory $category, string $status = 'draft'): Insight
{
    return Insight::create([
        'uuid' => Str::uuid(),
        'category_id' => $category->id,
        'title' => 'Existing '.$status.' article',
        'slug' => 'existing-'.Str::uuid(),
        'content' => '<p>Preserved body</p>',
        'status' => $status,
        'published_at' => $status === 'published' ? now() : null,
    ]);
}

it('renders taxonomy routes and preserves the modal workflow and scoped validation feedback', function (string $base, string $model, string $title) {
    $first = $model::create(['name' => 'Original record']);
    $second = $model::create(['name' => 'Already taken']);
    $this->actingAs(taxonomyRoot());
    $this->get(route($base.'.index'))->assertOk()->assertSee($title)->assertSee('Original record')
        ->assertSee('data-bs-target="#taxonomy-'.$first->id.'"', false)
        ->assertSee('name="_version" value="'.CmsPublishing::version($first->fresh()).'"', false);
    $this->get(route($base.'.create'))->assertOk()->assertSee('name="name"', false);
    $this->get(route($base.'.edit', $first))->assertOk()->assertSee('value="Original record"', false);
    $this->get(route($base.'.show', $first))->assertRedirect(route($base.'.index').'#taxonomy-record-'.$first->id);
    $this->get(route($base.'.edit', $first->id.'x'))->assertNotFound();
    $this->get(route($base.'.edit', 99999))->assertNotFound();
    $this->get(route($base.'.show', 99999))->assertNotFound();
    $this->putJson(route($base.'.update', 99999), ['name' => 'Missing'])->assertNotFound();
    $this->postJson(route($base.'.store'), ['name' => str_repeat('x', 256)])->assertUnprocessable()->assertJsonValidationErrors('name');

    $this->from(route($base.'.index'))->put(route($base.'.update', $first), [
        'name' => $second->name, '_version' => CmsPublishing::version($first), '_taxonomy_form' => (string) $first->id,
    ])->assertRedirect(route($base.'.index'))->assertSessionHasErrors('name')->assertSessionHasInput('name', 'Already taken');
    $this->get(route($base.'.index'))->assertOk()->assertSee('data-taxonomy-reopen="taxonomy-'.$first->id.'"', false)->assertSee('This name is already in use.');
    $this->from(route($base.'.index'))->post(route($base.'.store'), ['name' => ['invalid'], '_taxonomy_form' => 'create'])->assertSessionHasErrors('name');
    $this->get(route($base.'.index'))->assertOk();

    $this->post(route($base.'.store'), ['name' => 'New record'])->assertRedirect(route($base.'.index'));
    $this->put(route($base.'.update', $first), ['name' => 'Updated record', '_version' => CmsPublishing::version($first)])->assertRedirect(route($base.'.index'));
    $this->assertDatabaseHas($first->getTable(), ['id' => $first->id, 'name' => 'Updated record']);
    $this->putJson(route($base.'.update', $first), ['name' => 'Stale edit', '_version' => CmsPublishing::version($first)])->assertConflict();
    $this->deleteJson(route($base.'.destroy', $first), ['_version' => CmsPublishing::version($first)])->assertConflict();
    $this->delete(route($base.'.destroy', $first), ['_version' => CmsPublishing::version($first->refresh())])->assertRedirect(route($base.'.index'));
    $this->assertDatabaseMissing($first->getTable(), ['id' => $first->id]);
    $action = $base === 'categories' ? 'insight_category' : 'insight_tag';
    foreach (['updated', 'deleted'] as $verb) {
        $this->assertDatabaseHas('security_audit_logs', ['action' => "$action.$verb", 'subject' => "$action:".$first->id]);
    }
    $this->assertDatabaseHas('security_audit_logs', ['action' => "$action.created", 'subject' => "$action:".$model::where('name', 'New record')->value('id')]);
})->with([
    ['categories', InsightCategory::class, 'Insight Categories'],
    ['tags', InsightTag::class, 'Insight Tags'],
]);

it('rejects referenced categories and tags at HTTP and database layers for every article status', function () {
    $this->actingAs(taxonomyRoot());
    $category = InsightCategory::create(['name' => 'In use']);
    $tag = InsightTag::create(['name' => 'In use']);
    $articles = collect(['draft', 'published', 'archived'])->map(function ($status) use ($category, $tag) {
        $article = taxonomyArticle($category, $status);
        $article->tags()->attach($tag->id);

        return $article;
    });
    foreach (['categories' => $category, 'tags' => $tag] as $base => $record) {
        $this->deleteJson(route($base.'.destroy', $record), ['_version' => CmsPublishing::version($record)])
            ->assertUnprocessable()->assertJsonValidationErrors('taxonomy');
        expect(fn () => DB::table($record->getTable())->where('id', $record->id)->delete())->toThrow(QueryException::class);
        expect(fn () => DB::table($record->getTable())->insert(['name' => $record->name]))->toThrow(QueryException::class);
        if (DB::getDriverName() === 'sqlite') {
            expect(fn () => DB::statement('INSERT OR REPLACE INTO '.$record->getTable().' (name) VALUES (?)', [$record->name]))->toThrow(QueryException::class);
            $unused = $record->newQuery()->create(['name' => 'Unused']);
            expect(fn () => DB::statement('UPDATE OR REPLACE '.$record->getTable().' SET name = ? WHERE id = ?', [$record->name, $unused->id]))->toThrow(QueryException::class);
            expect($unused->fresh()->name)->toBe('Unused');
        }
    }
    foreach ($articles as $article) {
        expect($article->fresh()->only(['id', 'category_id', 'status', 'content']))->toBe($article->only(['id', 'category_id', 'status', 'content']));
        $this->assertDatabaseHas('insight_pivot_tags', ['insight_id' => $article->id, 'tag_id' => $tag->id]);
    }
    $first = $articles->first();
    expect(fn () => DB::table('insight_pivot_tags')->insert(['insight_id' => $first->id, 'tag_id' => $tag->id]))->toThrow(QueryException::class);
    app(CmsPublishing::class)->delete(auth()->user(), (string) auth()->user()->auth_version, 'insights', $first->id);
    $this->assertDatabaseMissing('insight_pivot_tags', ['insight_id' => $first->id]);
    DB::table('insights')->where('id', $articles->last()->id)->delete();
    $this->assertDatabaseMissing('insight_pivot_tags', ['insight_id' => $articles->last()->id]);
    $this->assertDatabaseHas('insight_pivot_tags', ['insight_id' => $articles[1]->id, 'tag_id' => $tag->id]);
    expect($category->fresh())->not->toBeNull();
    expect($tag->fresh())->not->toBeNull();
});

it('revalidates selected taxonomy inside the Insight transaction and leaves the article intact', function () {
    $root = taxonomyRoot();
    $category = InsightCategory::create(['name' => 'Current']);
    $deletedCategory = InsightCategory::create(['name' => 'Retired']);
    $deletedTag = InsightTag::create(['name' => 'Retired']);
    $article = taxonomyArticle($category);
    $deletedCategory->delete();
    $deletedTag->delete();
    $this->actingAs($root);
    $this->postJson(route('insights.store'), [
        'title' => 'Invalid assignment', 'category_id' => $deletedCategory->id, 'content' => 'Content', 'tags' => [$deletedTag->id],
    ])->assertUnprocessable()->assertJsonValidationErrors(['category_id', 'tags.0']);
    foreach (['category_id' => $deletedCategory->id, 'tags' => [$deletedTag->id]] as $field => $value) {
        try {
            app(CmsPublishing::class)->insight($root, (string) $root->auth_version, $article->id, [$field => $value, 'title' => 'Uncommitted']);
            $this->fail('A missing taxonomy record was accepted.');
        } catch (ValidationException $error) {
            expect($error->errors())->toHaveKey($field);
        }
        expect($article->fresh()->title)->toBe($article->title);
    }
});

it('requires current Insight permissions on the forms and crafted writes', function () {
    $category = InsightCategory::create(['name' => 'Existing']);
    $version = CmsPublishing::version($category);
    $this->get(route('categories.edit', $category))->assertRedirect(route('login'));
    $this->postJson(route('tags.store'), ['name' => 'Crafted'])->assertUnauthorized();
    $root = taxonomyRoot();
    $viewer = User::factory()->create();
    $role = app(RbacAdministration::class)->role($root, null, ['name' => 'Taxonomy Viewer', 'permissions' => ['insights.view']]);
    app(RbacAdministration::class)->assign($root, $viewer, ['roles' => [$role->id], 'cms_access' => true, 'is_active' => true]);
    $this->actingAs($viewer)->get(route('categories.index'))->assertOk()->assertDontSee('Add Category')->assertDontSee('>Edit</button>', false);
    $this->get(route('categories.edit', $category))->assertForbidden();
    $this->putJson(route('categories.update', $category), ['name' => 'Crafted', '_version' => $version])->assertForbidden();
    $this->deleteJson(route('categories.destroy', $category), ['_version' => $version])->assertForbidden();
    $this->actingAs($root)->withSession(['auth_version' => 'previous']);
    $this->postJson(route('tags.store'), ['name' => 'Stale session'])->assertUnauthorized();
    $this->actingAs($root);
    Rbac::mutate(fn () => Rbac::revoke($root->fresh()));
    $this->postJson(route('tags.store'), ['name' => 'Revoked session'])->assertUnauthorized();
    expect($category->fresh()->name)->toBe('Existing');
    expect(InsightTag::count())->toBe(0);
});

it('returns safe database failure feedback and leaves the record and audit trail intact', function () {
    $this->actingAs(taxonomyRoot());
    $tag = InsightTag::create(['name' => 'Prior name']);
    DB::unprepared("CREATE TRIGGER taxonomy_synthetic_failure BEFORE UPDATE ON insight_tags BEGIN SELECT RAISE(ABORT, 'PRIVATE_SYNTHETIC_DATABASE_ERROR'); END");
    $payload = ['name' => 'Pending name', '_version' => CmsPublishing::version($tag)];
    $this->putJson(route('tags.update', $tag), $payload)->assertServiceUnavailable()
        ->assertExactJson(['message' => 'The change could not be saved. Please try again.']);
    $this->from(route('tags.index'))->put(route('tags.update', $tag), $payload + ['_taxonomy_form' => (string) $tag->id])
        ->assertRedirect(route('tags.index'))->assertSessionHasInput('name', 'Pending name');
    $this->get(route('tags.index'))->assertSee('The change could not be saved.')->assertDontSee('PRIVATE_SYNTHETIC_DATABASE_ERROR');
    expect($tag->fresh()->name)->toBe('Prior name');
    $this->assertDatabaseMissing('security_audit_logs', ['action' => 'insight_tag.updated', 'subject' => 'insight_tag:'.$tag->id]);
})->skip(fn () => DB::getDriverName() !== 'sqlite', 'Uses a disposable SQLite failure trigger.');
