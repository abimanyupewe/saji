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
});

test('admin can view categories in an assigned branch', function () {
    Category::factory()->count(2)->create(['branch_id' => $this->branch->id]);

    $this->actingAs($this->admin)
        ->get(route('branches.categories.index', $this->branch))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Categories/Index')
            ->has('categories.data', 2));
});

test('admin can create a category in an assigned branch', function () {
    $this->actingAs($this->admin)
        ->post(route('branches.categories.store', $this->branch), ['name' => 'Minuman'])
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('branches.categories.index', $this->branch));

    $this->assertDatabaseHas('categories', [
        'branch_id' => $this->branch->id,
        'name' => 'Minuman',
    ]);
});

test('category name must be unique within a branch', function () {
    Category::factory()->create(['branch_id' => $this->branch->id, 'name' => 'Makanan']);

    $this->actingAs($this->admin)
        ->post(route('branches.categories.store', $this->branch), ['name' => 'Makanan'])
        ->assertSessionHasErrors('name');
});

test('category name may repeat in another branch', function () {
    $otherBranch = Branch::factory()->create();
    Category::factory()->create(['branch_id' => $otherBranch->id, 'name' => 'Makanan']);

    $this->actingAs($this->admin)
        ->post(route('branches.categories.store', $this->branch), ['name' => 'Makanan'])
        ->assertSessionHasNoErrors();
});

test('admin cannot manage categories in another branch', function () {
    $otherBranch = Branch::factory()->create();

    $this->actingAs($this->admin)
        ->get(route('branches.categories.index', $otherBranch))
        ->assertForbidden();

    $this->actingAs($this->admin)
        ->post(route('branches.categories.store', $otherBranch), ['name' => 'Minuman'])
        ->assertForbidden();
});

test('category binding is scoped to the branch', function () {
    $otherCategory = Category::factory()->create();

    $this->actingAs($this->admin)
        ->get(route('branches.categories.edit', [$this->branch, $otherCategory]))
        ->assertNotFound();
});

test('category cannot be deleted while products use it', function () {
    $category = Category::factory()->create(['branch_id' => $this->branch->id]);
    Product::factory()->create([
        'branch_id' => $this->branch->id,
        'category_id' => $category->id,
    ]);

    $this->actingAs($this->admin)
        ->delete(route('branches.categories.destroy', [$this->branch, $category]))
        ->assertSessionHasErrors('category');

    expect($category->fresh())->not->toBeNull();
});

test('unused category can be deleted', function () {
    $category = Category::factory()->create(['branch_id' => $this->branch->id]);

    $this->actingAs($this->admin)
        ->delete(route('branches.categories.destroy', [$this->branch, $category]))
        ->assertSessionHasNoErrors();

    expect($category->fresh())->toBeNull();
});

test('cashier cannot manage categories', function () {
    $cashier = User::factory()->cashier()->create();
    $cashier->branches()->attach($this->branch);

    $this->actingAs($cashier)
        ->get(route('branches.categories.index', $this->branch))
        ->assertForbidden();

    $this->actingAs($cashier)
        ->post(route('branches.categories.store', $this->branch), ['name' => 'Minuman'])
        ->assertForbidden();
});
