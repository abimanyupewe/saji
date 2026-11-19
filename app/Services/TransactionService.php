<?php

namespace App\Services;

use App\Models\Branch;
use App\Models\DiningTable;
use App\Models\Product;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class TransactionService
{
    /**
     * @param  array{order_type: 'dine_in'|'takeaway', table_id?: int, items: array<int, array{product_id: int, quantity: int}>, amount_received: string}  $data
     */
    public function checkout(User $user, Branch $branch, array $data): Transaction
    {
        return DB::transaction(function () use ($user, $branch, $data): Transaction {
            $products = Product::query()
                ->whereKey(collect($data['items'])->pluck('product_id'))
                ->whereBelongsTo($branch)
                ->where('is_active', true)
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            if ($products->count() !== count($data['items'])) {
                throw ValidationException::withMessages([
                    'items' => 'Produk tidak tersedia untuk cabang ini.',
                ]);
            }

            $diningTable = $this->lockDiningTable($branch, $data);
            $subtotalInCents = 0;
            $items = [];

            foreach ($data['items'] as $item) {
                $product = $products->get($item['product_id']);
                $priceInCents = $this->toCents($product->price);
                $itemSubtotalInCents = $priceInCents * $item['quantity'];
                $subtotalInCents += $itemSubtotalInCents;

                $items[] = [
                    'product_id' => $product->id,
                    'product_name' => $product->name,
                    'price' => $this->fromCents($priceInCents),
                    'quantity' => $item['quantity'],
                    'subtotal' => $this->fromCents($itemSubtotalInCents),
                ];
            }

            $amountReceivedInCents = $this->toCents($data['amount_received']);

            if ($amountReceivedInCents < $subtotalInCents) {
                throw ValidationException::withMessages([
                    'amount_received' => 'Nominal pembayaran kurang dari total transaksi.',
                ]);
            }

            $transaction = Transaction::create([
                'branch_id' => $branch->id,
                'user_id' => $user->id,
                'table_id' => $diningTable?->id,
                'invoice_number' => 'INV-'.Str::upper((string) Str::ulid()),
                'order_type' => $data['order_type'],
                'subtotal' => $this->fromCents($subtotalInCents),
                'total' => $this->fromCents($subtotalInCents),
            ]);

            $transaction->items()->createMany($items);
            $transaction->payment()->create([
                'payment_method' => 'cash',
                'amount_received' => $this->fromCents($amountReceivedInCents),
                'change_amount' => $this->fromCents($amountReceivedInCents - $subtotalInCents),
                'paid_at' => now(),
            ]);

            if ($diningTable !== null) {
                // shortcut: no table-release flow yet, add it before serving a second dine-in at the same table.
                $diningTable->update(['status' => 'occupied']);
            }

            return $transaction->load(['branch', 'cashier', 'diningTable', 'items.product', 'payment']);
        });
    }

    /**
     * @param  array{order_type: 'dine_in'|'takeaway', table_id?: int}  $data
     */
    private function lockDiningTable(Branch $branch, array $data): ?DiningTable
    {
        if ($data['order_type'] === 'takeaway') {
            return null;
        }

        $diningTable = DiningTable::query()
            ->whereKey($data['table_id'])
            ->whereBelongsTo($branch)
            ->lockForUpdate()
            ->first();

        if ($diningTable === null || $diningTable->status !== 'available') {
            throw ValidationException::withMessages([
                'table_id' => 'Meja tidak tersedia untuk transaksi dine-in.',
            ]);
        }

        return $diningTable;
    }

    private function toCents(string $amount): int
    {
        [$whole, $fraction] = array_pad(explode('.', $amount, 2), 2, '');

        return ((int) $whole * 100) + (int) str_pad($fraction, 2, '0');
    }

    private function fromCents(int $amount): string
    {
        return sprintf('%d.%02d', intdiv($amount, 100), $amount % 100);
    }
}
