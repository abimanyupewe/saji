<?php

namespace App\Services;

use App\Models\Transaction;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

class ReportService
{
    /**
     * @return Builder<Transaction>
     */
    public function query(User $user, ?int $branchId, CarbonInterface $from, CarbonInterface $to): Builder
    {
        return Transaction::query()
            ->accessibleBy($user)
            ->whereBetween('created_at', [
                $from->copy()->startOfDay(),
                $to->copy()->endOfDay(),
            ])
            ->when($branchId !== null, fn (Builder $query): Builder => $query->where('branch_id', $branchId));
    }

    /**
     * @return array{transaction_count: int, total_sales: string}
     */
    public function summary(User $user, ?int $branchId, CarbonInterface $from, CarbonInterface $to): array
    {
        $row = $this->query($user, $branchId, $from, $to)
            ->toBase()
            ->selectRaw('COUNT(*) as transaction_count, COALESCE(SUM(total), 0) as total_sales')
            ->first();

        return [
            'transaction_count' => (int) $row->transaction_count,
            'total_sales' => $this->money($row->total_sales),
        ];
    }

    /**
     * @return Collection<int, array{date: string, transaction_count: int, total_sales: string}>
     */
    public function dailySales(User $user, ?int $branchId, CarbonInterface $from, CarbonInterface $to): Collection
    {
        return $this->query($user, $branchId, $from, $to)
            ->toBase()
            ->selectRaw('DATE(created_at) as sale_date, COUNT(*) as transaction_count, COALESCE(SUM(total), 0) as total_sales')
            ->groupByRaw('DATE(created_at)')
            ->orderBy('sale_date')
            ->get()
            ->map(fn (object $row): array => [
                'date' => (string) $row->sale_date,
                'transaction_count' => (int) $row->transaction_count,
                'total_sales' => $this->money($row->total_sales),
            ]);
    }

    /**
     * @return Collection<int, Transaction>
     */
    public function recentTransactions(User $user, ?int $branchId = null, int $limit = 5): Collection
    {
        return Transaction::query()
            ->accessibleBy($user)
            ->when($branchId !== null, fn (Builder $query): Builder => $query->where('branch_id', $branchId))
            ->with(['branch:id,name', 'cashier:id,name', 'payment'])
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->limit($limit)
            ->get();
    }

    private function money(mixed $value): string
    {
        return number_format((float) $value, 2, '.', '');
    }
}
