<?php

namespace Database\Factories;

use App\Models\Branch;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Transaction>
 */
class TransactionFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'branch_id' => Branch::factory(),
            'user_id' => User::factory(),
            'table_id' => null,
            'invoice_number' => fake()->unique()->bothify('INV-########'),
            'order_type' => 'takeaway',
            'subtotal' => 10000,
            'total' => 10000,
            'status' => 'completed',
        ];
    }
}
