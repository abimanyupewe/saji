<?php

use App\Models\Branch;
use App\Models\Category;
use App\Models\DiningTable;
use App\Models\Product;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->branch = Branch::factory()->create();
    $this->cashier = User::factory()->cashier()->create();
    $this->cashier->branches()->attach($this->branch);
    $this->category = Category::factory()->create(['branch_id' => $this->branch->id]);
});

test('cashier sees only active products and available tables for the branch', function () {
    Product::factory()->create([
        'branch_id' => $this->branch->id,
        'category_id' => $this->category->id,
        'name' => 'Kopi',
        'is_active' => true,
    ]);
    Product::factory()->create([
        'branch_id' => $this->branch->id,
        'category_id' => $this->category->id,
        'name' => 'Produk Nonaktif',
        'is_active' => false,
    ]);
    DiningTable::factory()->create([
        'branch_id' => $this->branch->id,
        'name' => 'Meja Tersedia',
        'status' => 'available',
    ]);
    DiningTable::factory()->create([
        'branch_id' => $this->branch->id,
        'name' => 'Meja Terisi',
        'status' => 'occupied',
    ]);

    $this->actingAs($this->cashier)
        ->get(route('pos.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('POS/Index')
            ->where('branch.id', $this->branch->id)
            ->has('products', 1)
            ->where('products.0.name', 'Kopi')
            ->has('tables', 1)
            ->where('tables.0.name', 'Meja Tersedia'));
});

test('cashier cannot open the pos for another branch', function () {
    $otherBranch = Branch::factory()->create();

    $this->actingAs($this->cashier)
        ->get(route('pos.index', ['branch_id' => $otherBranch->id]))
        ->assertForbidden();
});

test('pos rejects an inactive branch', function () {
    $inactiveBranch = Branch::factory()->create(['is_active' => false]);
    $this->cashier->branches()->attach($inactiveBranch);

    $this->actingAs($this->cashier)
        ->get(route('pos.index', ['branch_id' => $inactiveBranch->id]))
        ->assertForbidden();
});

test('owner can open the pos for any active branch', function () {
    $owner = User::factory()->owner()->create();
    $otherBranch = Branch::factory()->create();

    $this->actingAs($owner)
        ->get(route('pos.index', ['branch_id' => $otherBranch->id]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('POS/Index')
            ->where('branch.id', $otherBranch->id));
});
