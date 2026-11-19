<?php

use App\Models\Branch;
use App\Models\Transaction;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->branchA = Branch::factory()->create(['name' => 'Cabang A']);
    $this->branchB = Branch::factory()->create(['name' => 'Cabang B']);

    $this->owner = User::factory()->owner()->create();
    $this->admin = User::factory()->admin()->create();
    $this->admin->branches()->attach($this->branchA);
    $this->cashierA = User::factory()->cashier()->create();
    $this->cashierA->branches()->attach($this->branchA);
    $this->cashierB = User::factory()->cashier()->create();
    $this->cashierB->branches()->attach($this->branchB);

    Transaction::factory()->create([
        'branch_id' => $this->branchA->id,
        'user_id' => $this->cashierA->id,
        'total' => 10000,
        'created_at' => now(),
    ]);
    Transaction::factory()->create([
        'branch_id' => $this->branchA->id,
        'user_id' => $this->cashierA->id,
        'total' => 5000,
        'created_at' => now(),
    ]);
    Transaction::factory()->create([
        'branch_id' => $this->branchB->id,
        'user_id' => $this->cashierB->id,
        'total' => 20000,
        'created_at' => now(),
    ]);
});

test('owner dashboard summarizes every branch', function () {
    $this->actingAs($this->owner)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Dashboard')
            ->where('today.transaction_count', 3)
            ->where('today.total_sales', '35000.00')
            ->where('month.transaction_count', 3)
            ->where('month.total_sales', '35000.00')
            ->has('recentTransactions', 3));
});

test('admin dashboard is limited to assigned branches', function () {
    $this->actingAs($this->admin)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('today.transaction_count', 2)
            ->where('today.total_sales', '15000.00')
            ->has('recentTransactions', 2));
});

test('cashier dashboard is limited to their own transactions', function () {
    Transaction::factory()->create([
        'branch_id' => $this->branchA->id,
        'user_id' => User::factory()->cashier()->create(),
        'total' => 40000,
        'created_at' => now(),
    ]);

    $this->actingAs($this->cashierA)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('today.transaction_count', 2)
            ->where('today.total_sales', '15000.00'));
});

test('admin cannot filter the dashboard by another branch', function () {
    $this->actingAs($this->admin)
        ->get(route('dashboard', ['branch_id' => $this->branchB->id]))
        ->assertForbidden();
});

test('owner report summarizes every branch', function () {
    $this->actingAs($this->owner)
        ->get(route('reports.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Reports/Index')
            ->where('summary.transaction_count', 3)
            ->where('summary.total_sales', '35000.00')
            ->has('dailySales', 1)
            ->where('dailySales.0.transaction_count', 3)
            ->where('dailySales.0.total_sales', '35000.00'));
});

test('admin report is limited to assigned branches', function () {
    $this->actingAs($this->admin)
        ->get(route('reports.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('summary.transaction_count', 2)
            ->where('summary.total_sales', '15000.00'));
});

test('cashier cannot view reports', function () {
    $this->actingAs($this->cashierA)
        ->get(route('reports.index'))
        ->assertForbidden();
});

test('report date range excludes transactions outside the range', function () {
    Transaction::factory()->create([
        'branch_id' => $this->branchA->id,
        'user_id' => $this->cashierA->id,
        'total' => 99000,
        'created_at' => now()->subMonth(),
    ]);

    $this->actingAs($this->owner)
        ->get(route('reports.index', [
            'date_from' => now()->toDateString(),
            'date_to' => now()->toDateString(),
        ]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('summary.transaction_count', 3)
            ->where('summary.total_sales', '35000.00'));
});

test('admin cannot request a report for another branch', function () {
    $this->actingAs($this->admin)
        ->get(route('reports.index', ['branch_id' => $this->branchB->id]))
        ->assertForbidden();
});
