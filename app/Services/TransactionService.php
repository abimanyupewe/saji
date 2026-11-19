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
    public function checkout(User $user, Branch $branch, CheckoutData $data): Transaction
    {
        if (! $branch->is_active) {
            throw ValidationException::withMessages([
                'branch' => 'Cabang tidak aktif untuk transaksi baru.',
            ]);
        }

        return DB::transaction(function () use ($user, $branch, $data): Transaction {
            $products = Product::query()
                ->whereKey(collect($data->items)->pluck('product_id'))
                ->whereBelongsTo($branch)
                ->where('is_active', true)
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            if ($products->count() !== count($data->items)) {
                throw ValidationException::withMessages([
                    'items' => 'Produk tidak tersedia untuk cabang ini.',
                ]);
            }

            $diningTable = $this->lockDiningTable($branch, $data);
            $subtotalInCents = 0;
            $items = [];

            foreach ($data->items as $item) {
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

            $amountReceivedInCents = $this->toCents($data->amountReceived);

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
                'order_type' => $data->orderType,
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

    private function lockDiningTable(Branch $branch, CheckoutData $data): ?DiningTable
    {
        if ($data->orderType === 'takeaway') {
            return null;
        }

        if ($data->tableId === null) {
            throw ValidationException::withMessages([
                'table_id' => 'Meja wajib dipilih untuk transaksi dine-in.',
            ]);
        }

        $diningTable = DiningTable::query()
            ->whereKey($data->tableId)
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

    private function toCents(string|float|int $amount): int
    {
        [$whole, $fraction] = array_pad(explode('.', (string) $amount, 2), 2, '');

        return ((int) $whole * 100) + (int) str_pad($fraction, 2, '0');
    }

    private function fromCents(int $amount): string
    {
        return sprintf('%d.%02d', intdiv($amount, 100), $amount % 100);
    }
}
