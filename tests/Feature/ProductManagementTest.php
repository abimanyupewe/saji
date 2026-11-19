<?php

use App\Models\Branch;
use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->branch = Branch::factory()->create();
    $this->admin = User::factory()->admin()->create();
    $this->admin->branches()->attach($this->branch);
    $this->category = Category::factory()->create(['branch_id' => $this->branch->id]);
});

test('admin can view products in an assigned branch', function () {
    Product::factory()->count(2)->create([
        'branch_id' => $this->branch->id,
        'category_id' => $this->category->id,
    ]);

    $this->actingAs($this->admin)
        ->get(route('branches.products.index', $this->branch))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Products/Index')
            ->has('products.data', 2));
});

test('admin can create a product', function () {
    $this->actingAs($this->admin)
        ->post(route('branches.products.store', $this->branch), [
            'category_id' => $this->category->id,
            'name' => 'Kopi Susu',
            'description' => 'Kopi dengan susu',
            'price' => '15000.50',
            'is_active' => true,
        ])
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('branches.products.index', $this->branch));

    $product = Product::where('name', 'Kopi Susu')->firstOrFail();

    expect($product->branch_id)->toBe($this->branch->id)
        ->and($product->category_id)->toBe($this->category->id)
        ->and($product->price)->toBe('15000.50')
        ->and($product->is_active)->toBeTrue();
});

test('product price may not be negative', function () {
    $this->actingAs($this->admin)
        ->post(route('branches.products.store', $this->branch), [
            'category_id' => $this->category->id,
            'name' => 'Kopi',
            'price' => '-1',
        ])
        ->assertSessionHasErrors('price');
});

test('product price may not have more than two decimals', function () {
    $this->actingAs($this->admin)
        ->post(route('branches.products.store', $this->branch), [
            'category_id' => $this->category->id,
            'name' => 'Kopi',
            'price' => '1000.123',
        ])
        ->assertSessionHasErrors('price');
});

test('product category must belong to the same branch', function () {
    $otherCategory = Category::factory()->create();

    $this->actingAs($this->admin)
        ->post(route('branches.products.store', $this->branch), [
            'category_id' => $otherCategory->id,
            'name' => 'Kopi',
            'price' => '10000',
        ])
        ->assertSessionHasErrors('category_id');
});

test('admin can deactivate a product', function () {
    $product = Product::factory()->create([
        'branch_id' => $this->branch->id,
        'category_id' => $this->category->id,
        'is_active' => true,
    ]);

    $this->actingAs($this->admin)
        ->patch(route('branches.products.update', [$this->branch, $product]), ['is_active' => false])
        ->assertSessionHasNoErrors();

    expect($product->refresh()->is_active)->toBeFalse();
});

test('admin cannot manage products in another branch', function () {
    $otherBranch = Branch::factory()->create();

    $this->actingAs($this->admin)
        ->get(route('branches.products.index', $otherBranch))
        ->assertForbidden();

    $this->actingAs($this->admin)
        ->post(route('branches.products.store', $otherBranch), [
            'category_id' => Category::factory()->create(['branch_id' => $otherBranch->id])->id,
            'name' => 'Kopi',
            'price' => '10000',
        ])
        ->assertForbidden();
});

test('cashier cannot manage products', function () {
    $cashier = User::factory()->cashier()->create();
    $cashier->branches()->attach($this->branch);

    $this->actingAs($cashier)
        ->get(route('branches.products.index', $this->branch))
        ->assertForbidden();
});
