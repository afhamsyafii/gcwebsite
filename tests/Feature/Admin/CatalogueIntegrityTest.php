<?php

use App\Models\Menu;
use App\Models\MenuItem;
use App\Models\Page;
use App\Models\Product;
use App\Models\User;
use App\Services\Website\Administration;
use Illuminate\Support\Facades\Artisan;

beforeEach(function () {
    $root = User::factory()->create();
    Artisan::call('rbac:super-admin', ['user' => $root->id, '--reviewed' => true]);
    $this->actingAs($root->refresh());
});

it('maintains product identity and pricing when staff hide and republish a product', function () {
    $data = [
        'product_name' => 'Integrity product', 'product_type' => 'Technology', 'product_group' => 'General Product',
        'product_desc' => 'Product description', 'product_url' => '/services', 'status' => true,
    ];
    $product = Product::create($data);
    $product->features()->create(['feature_title' => 'Existing feature', 'sort_order' => 0]);
    $price = $product->pricing()->create(['pricing_name' => 'Starter', 'pricing_duration' => 'month', 'price' => 10, 'status' => true]);
    $this->get(route('products.edit', $product))->assertOk()->assertSee('Publication status');
    $this->get(route('products.show', $product))->assertRedirect(route('products.index').'#product-'.$product->id);
    $this->get(route('products.show', 99999))->assertNotFound();
    $payload = $data + ['features' => [['feature_title' => 'Existing feature']], '_version' => Administration::version($product->refresh())];
    $this->putJson(route('products.update', $product), array_replace($payload, ['status' => 'unrecognized']))->assertUnprocessable()->assertJsonValidationErrors('status');
    $this->put(route('products.update', $product), array_replace($payload, ['status' => '0']))->assertRedirect(route('products.index'));
    expect(Product::active()->whereKey($product->id)->exists())->toBeFalse();
    $this->get('/software-solutions')->assertOk()->assertDontSee($product->product_name);
    $this->get('/')->assertOk()->assertDontSee($product->product_name);

    unset($payload['status']);
    $payload['_version'] = Administration::version($product->refresh());
    $this->put(route('products.update', $product), $payload)->assertRedirect(route('products.index'));
    expect($product->refresh()->status)->toBeFalse();
    $payload['_version'] = Administration::version($product);
    $this->put(route('products.update', $product), $payload + ['status' => '1'])->assertRedirect(route('products.index'));
    expect(Product::active()->whereKey($product->id)->exists())->toBeTrue();
    $this->get('/software-solutions')->assertOk()->assertSee($product->product_name);
    $this->get('/')->assertOk()->assertSee($product->product_name);
    expect($product->pricing()->pluck('id')->all())->toBe([$price->id]);
    expect($product->features()->pluck('feature_title')->all())->toBe(['Existing feature']);
});

it('rejects foreign, self and descendant menu parents and round-trips selected destinations', function () {
    $menu = Menu::create(['menu_name' => 'Header', 'location_name' => 'header']);
    $other = Menu::create(['menu_name' => 'Footer', 'location_name' => 'footer']);
    $parent = MenuItem::create(['menu_id' => $menu->id, 'item_name' => 'Parent', 'url' => '/services']);
    $child = MenuItem::create(['menu_id' => $menu->id, 'item_name' => 'Child', 'parent_id' => $parent->id, 'url' => '/services']);
    $foreign = MenuItem::create(['menu_id' => $other->id, 'item_name' => 'Foreign', 'url' => '/services']);
    $page = Page::create(['page_name' => 'Our page', 'slug' => 'our-page', 'page_content' => '<p>Content</p>', 'is_active' => true]);
    $target = '/page/'.$page->slug;
    $values = ['item_name' => 'New link', 'link_type' => 'page', 'internal_url' => $target, 'visibility' => 'on'];

    $this->get(route('menus.show', $menu))->assertRedirect(route('menu.items.index', $menu));
    $this->postJson(route('menu.items.store'), $values + ['menu_id' => $menu->id, 'parent_id' => $foreign->id])->assertUnprocessable()->assertJsonValidationErrors('parent_id');
    $payload = $values + ['_version' => Administration::version($parent->refresh())];
    foreach ([$parent, $child, $foreign] as $invalid) {
        $this->putJson(route('menu.items.update', $parent), $payload + ['parent_id' => $invalid->id])->assertUnprocessable()->assertJsonValidationErrors('parent_id');
    }
    expect($parent->fresh()->parent_id)->toBeNull();
    expect($child->fresh()->parent_id)->toBe($parent->id);
    $this->put(route('menu.items.update', $parent), $payload)->assertRedirect(route('menu.items.index', $menu));
    expect($parent->fresh()->page_id)->toBe($page->id);
    $this->get(route('menu.items.edit', $parent))->assertOk()->assertSee('value="'.$target.'" selected', false);
    $this->putJson(route('menu.items.update', $parent), $payload)->assertConflict();
    $this->deleteJson(route('menu.items.destroy', $parent), ['_version' => $payload['_version']])->assertConflict();
    $this->put(route('menu.items.update', $parent), array_replace($payload, [
        'link_type' => 'custom', 'custom_url' => '/about-us', '_version' => Administration::version($parent->refresh()),
    ]))->assertRedirect(route('menu.items.index', $menu));
    expect($parent->fresh()->page_id)->toBeNull();
    expect($parent->fresh()->url)->toBe('/about-us');
    $this->post(route('menu.items.store'), $values + ['menu_id' => $menu->id, 'parent_id' => $child->id])
        ->assertRedirect(route('menu.items.index', $menu));
    $this->assertDatabaseHas('menu_items', ['menu_id' => $menu->id, 'parent_id' => $child->id, 'page_id' => $page->id, 'url' => $target]);
    $this->assertDatabaseHas('security_audit_logs', ['action' => 'menu_item.updated', 'subject' => 'menu_item:'.$parent->id]);
});
