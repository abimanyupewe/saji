<?php

use App\Models\Branch;
use App\Models\Category;
use App\Models\DiningTable;
use App\Models\Product;
use App\Models\Transaction;
use App\Models\TransactionItem;
use App\Models\User;

beforeEach(function () {
    $this->branch = Branch::factory()->create();
    $this->cashier = User::factory()->cashier()->create();
    $this->cashier->branches()->attach($this->branch);
    $this->category = Category::factory()->create(['branch_id' => $this->branch->id]);
    $this->product = Product::factory()->create([
        'branch_id' => $this->branch->id,
        'category_id' => $this->category->id,
        'name' => 'Kopi',
        'price' => '10000.00',
        'is_active' => true,
    ]);
});

test('takeaway checkout stores a snapshot and calculates change', function () {
    $response = $this->actingAs($this->cashier)
        ->postJson(route('transactions.store', $this->branch), [
            'order_type' => 'takeaway',
            'items' => [
                ['product_id' => $this->product->id, 'quantity' => 2],
            ],
            'amount_received' => '25000',
        ]);

    $response
        ->assertCreated()
        ->assertJsonPath('transaction.table_id', null)
        ->assertJsonPath('transaction.total', '20000.00')
        ->assertJsonPath('transaction.payment.change_amount', '5000.00');

    $this->assertDatabaseHas('transactions', [
        'branch_id' => $this->branch->id,
        'user_id' => $this->cashier->id,
        'table_id' => null,
        'order_type' => 'takeaway',
        'total' => 20000.00,
    ]);

    $this->assertDatabaseHas('transaction_items', [
        'product_id' => $this->product->id,
        'product_name' => 'Kopi',
        'price' => 10000.00,
        'quantity' => 2,
        'subtotal' => 20000.00,
    ]);

    $this->assertDatabaseHas('payments', [
        'payment_method' => 'cash',
        'amount_received' => 25000.00,
        'change_amount' => 5000.00,
    ]);
});

test('dine in checkout marks the table occupied', function () {
    $table = DiningTable::factory()->create([
        'branch_id' => $this->branch->id,
        'status' => 'available',
    ]);

    $this->actingAs($this->cashier)
        ->postJson(route('transactions.store', $this->branch), [
            'order_type' => 'dine_in',
            'table_id' => $table->id,
            'items' => [
                ['product_id' => $this->product->id, 'quantity' => 1],
            ],
            'amount_received' => '10000',
        ])
        ->assertCreated()
        ->assertJsonPath('transaction.table_id', $table->id);

    expect($table->refresh()->status)->toBe('occupied');
});

test('payment less than the total is rejected', function () {
    $this->actingAs($this->cashier)
        ->postJson(route('transactions.store', $this->branch), [
            'order_type' => 'takeaway',
            'items' => [
                ['product_id' => $this->product->id, 'quantity' => 1],
            ],
            'amount_received' => '5000',
        ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('amount_received');

    expect(Transaction::count())->toBe(0);
});

test('inactive products cannot be sold', function () {
    $this->product->update(['is_active' => false]);

    $this->actingAs($this->cashier)
        ->postJson(route('transactions.store', $this->branch), [
            'order_type' => 'takeaway',
            'items' => [
                ['product_id' => $this->product->id, 'quantity' => 1],
            ],
            'amount_received' => '10000',
        ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('items');

    expect(Transaction::count())->toBe(0);
});

test('products from another branch cannot be sold', function () {
    $otherBranch = Branch::factory()->create();
    $otherCategory = Category::factory()->create(['branch_id' => $otherBranch->id]);
    $otherProduct = Product::factory()->create([
        'branch_id' => $otherBranch->id,
        'category_id' => $otherCategory->id,
    ]);

    $this->actingAs($this->cashier)
        ->postJson(route('transactions.store', $this->branch), [
            'order_type' => 'takeaway',
            'items' => [
                ['product_id' => $otherProduct->id, 'quantity' => 1],
            ],
            'amount_received' => '10000',
        ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('items');

    expect(Transaction::count())->toBe(0);
});

test('an occupied table cannot be used for dine in', function () {
    $table = DiningTable::factory()->create([
        'branch_id' => $this->branch->id,
        'status' => 'occupied',
    ]);

    $this->actingAs($this->cashier)
        ->postJson(route('transactions.store', $this->branch), [
            'order_type' => 'dine_in',
            'table_id' => $table->id,
            'items' => [
                ['product_id' => $this->product->id, 'quantity' => 1],
            ],
            'amount_received' => '10000',
        ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('table_id');
});

test('takeaway may not include a table', function () {
    $table = DiningTable::factory()->create(['branch_id' => $this->branch->id]);

    $this->actingAs($this->cashier)
        ->postJson(route('transactions.store', $this->branch), [
            'order_type' => 'takeaway',
            'table_id' => $table->id,
            'items' => [
                ['product_id' => $this->product->id, 'quantity' => 1],
            ],
            'amount_received' => '10000',
        ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('table_id');
});

test('cashier cannot checkout another branch', function () {
    $otherBranch = Branch::factory()->create();

    $this->actingAs($this->cashier)
        ->postJson(route('transactions.store', $otherBranch), [
            'order_type' => 'takeaway',
            'items' => [
                ['product_id' => $this->product->id, 'quantity' => 1],
            ],
            'amount_received' => '10000',
        ])
        ->assertForbidden();
});

test('inactive branch cannot accept a transaction', function () {
    $this->branch->update(['is_active' => false]);

    $this->actingAs($this->cashier)
        ->postJson(route('transactions.store', $this->branch), [
            'order_type' => 'takeaway',
            'items' => [
                ['product_id' => $this->product->id, 'quantity' => 1],
            ],
            'amount_received' => '10000',
        ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('branch');
});

test('checkout rolls back every write when a later step fails', function () {
    $table = DiningTable::factory()->create([
        'branch_id' => $this->branch->id,
        'status' => 'available',
    ]);

    TransactionItem::creating(function (): void {
        throw new RuntimeException('Simulated checkout failure.');
    });

    $this->withoutExceptionHandling();

    expect(fn () => $this->actingAs($this->cashier)
        ->postJson(route('transactions.store', $this->branch), [
            'order_type' => 'dine_in',
            'table_id' => $table->id,
            'items' => [
                ['product_id' => $this->product->id, 'quantity' => 1],
            ],
            'amount_received' => '10000',
        ]))
        ->toThrow(RuntimeException::class);

    expect(Transaction::count())->toBe(0)
        ->and(TransactionItem::count())->toBe(0)
        ->and($table->refresh()->status)->toBe('available');

    $this->assertDatabaseCount('payments', 0);
});
