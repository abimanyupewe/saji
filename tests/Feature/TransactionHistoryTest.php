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
    $this->cashierA2 = User::factory()->cashier()->create();
    $this->cashierA2->branches()->attach($this->branchA);
    $this->cashierB = User::factory()->cashier()->create();
    $this->cashierB->branches()->attach($this->branchB);

    $this->ownTransaction = Transaction::factory()->create([
        'branch_id' => $this->branchA->id,
        'user_id' => $this->cashierA->id,
        'total' => 10000,
        'invoice_number' => 'INV-OWN',
        'created_at' => now()->subDay(),
    ]);
    $this->otherCashierTransaction = Transaction::factory()->create([
        'branch_id' => $this->branchA->id,
        'user_id' => $this->cashierA2->id,
        'total' => 20000,
        'invoice_number' => 'INV-OTHER',
        'created_at' => now(),
    ]);
    $this->otherBranchTransaction = Transaction::factory()->create([
        'branch_id' => $this->branchB->id,
        'user_id' => $this->cashierB->id,
        'total' => 30000,
        'invoice_number' => 'INV-B',
        'created_at' => now(),
    ]);
});

test('owner sees transactions from every branch', function () {
    $this->actingAs($this->owner)
        ->get(route('transactions.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Transactions/Index')
            ->has('transactions.data', 3));
});

test('admin sees only assigned branch transactions', function () {
    $this->actingAs($this->admin)
        ->get(route('transactions.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Transactions/Index')
            ->has('transactions.data', 2)
            ->where('transactions.data.0.branch_id', $this->branchA->id));
});

test('cashier sees only their own transactions', function () {
    $this->actingAs($this->cashierA)
        ->get(route('transactions.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Transactions/Index')
            ->has('transactions.data', 1)
            ->where('transactions.data.0.invoice_number', 'INV-OWN'));
});

test('cashier does not see their own transactions from an inaccessible branch', function () {
    Transaction::factory()->create([
        'branch_id' => $this->branchB->id,
        'user_id' => $this->cashierA->id,
        'invoice_number' => 'INV-FOREIGN',
        'created_at' => now(),
    ]);

    $this->actingAs($this->cashierA)
        ->get(route('transactions.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('transactions.data', 1)
            ->where('transactions.data.0.invoice_number', 'INV-OWN'));
});

test('transactions can be filtered by branch', function () {
    $this->actingAs($this->owner)
        ->get(route('transactions.index', ['branch_id' => $this->branchB->id]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('transactions.data', 1)
            ->where('transactions.data.0.invoice_number', 'INV-B'));
});

test('admin cannot filter another branch', function () {
    $this->actingAs($this->admin)
        ->get(route('transactions.index', ['branch_id' => $this->branchB->id]))
        ->assertForbidden();
});

test('transactions can be filtered by date and invoice number', function () {
    $this->actingAs($this->owner)
        ->get(route('transactions.index', [
            'date_from' => now()->toDateString(),
            'search' => 'INV-OTHER',
        ]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('transactions.data', 1)
            ->where('transactions.data.0.invoice_number', 'INV-OTHER'));
});

test('owner can view a transaction from any branch', function () {
    $this->actingAs($this->owner)
        ->get(route('transactions.show', $this->otherBranchTransaction))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Transactions/Show')
            ->where('transaction.id', $this->otherBranchTransaction->id));
});

test('admin cannot view a transaction from another branch', function () {
    $this->actingAs($this->admin)
        ->get(route('transactions.show', $this->otherBranchTransaction))
        ->assertForbidden();
});

test('cashier cannot view another cashier transaction', function () {
    $this->actingAs($this->cashierA)
        ->get(route('transactions.show', $this->otherCashierTransaction))
        ->assertForbidden();
});

test('cashier can view their own transaction', function () {
    $this->actingAs($this->cashierA)
        ->get(route('transactions.show', $this->ownTransaction))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Transactions/Show')
            ->where('transaction.invoice_number', 'INV-OWN'));
});
