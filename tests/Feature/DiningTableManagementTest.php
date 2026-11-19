<?php

use App\Models\Branch;
use App\Models\DiningTable;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->branch = Branch::factory()->create();
    $this->admin = User::factory()->admin()->create();
    $this->admin->branches()->attach($this->branch);
});

test('admin can view tables in an assigned branch', function () {
    DiningTable::factory()->count(2)->create(['branch_id' => $this->branch->id]);

    $this->actingAs($this->admin)
        ->get(route('branches.tables.index', $this->branch))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Tables/Index')
            ->has('tables.data', 2));
});

test('admin can create a table', function () {
    $this->actingAs($this->admin)
        ->post(route('branches.tables.store', $this->branch), [
            'name' => 'Meja 1',
            'status' => 'available',
        ])
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('branches.tables.index', $this->branch));

    $this->assertDatabaseHas('dining_tables', [
        'branch_id' => $this->branch->id,
        'name' => 'Meja 1',
        'status' => 'available',
    ]);
});

test('table name must be unique within a branch', function () {
    DiningTable::factory()->create(['branch_id' => $this->branch->id, 'name' => 'Meja 1']);

    $this->actingAs($this->admin)
        ->post(route('branches.tables.store', $this->branch), [
            'name' => 'Meja 1',
            'status' => 'available',
        ])
        ->assertSessionHasErrors('name');
});

test('table status must be available or occupied', function () {
    $this->actingAs($this->admin)
        ->post(route('branches.tables.store', $this->branch), [
            'name' => 'Meja 1',
            'status' => 'reserved',
        ])
        ->assertSessionHasErrors('status');
});

test('admin can mark a table as available', function () {
    $table = DiningTable::factory()->create([
        'branch_id' => $this->branch->id,
        'status' => 'occupied',
    ]);

    $this->actingAs($this->admin)
        ->patch(route('branches.tables.update', [$this->branch, $table]), ['status' => 'available'])
        ->assertSessionHasNoErrors();

    expect($table->refresh()->status)->toBe('available');
});

test('admin cannot manage tables in another branch', function () {
    $otherBranch = Branch::factory()->create();

    $this->actingAs($this->admin)
        ->get(route('branches.tables.index', $otherBranch))
        ->assertForbidden();
});

test('cashier cannot manage tables', function () {
    $cashier = User::factory()->cashier()->create();
    $cashier->branches()->attach($this->branch);

    $this->actingAs($cashier)
        ->get(route('branches.tables.index', $this->branch))
        ->assertForbidden();
});
