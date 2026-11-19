<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreTransactionRequest;
use App\Http\Requests\TransactionIndexRequest;
use App\Models\Branch;
use App\Models\Transaction;
use App\Services\TransactionService;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class TransactionController extends Controller
{
    public function index(TransactionIndexRequest $request): Response
    {
        $filters = $request->validated();
        $user = $request->user();
        $branchId = $filters['branch_id'] ?? null;

        if ($branchId !== null) {
            $branch = Branch::query()->whereKey($branchId)->first();

            abort_unless($branch instanceof Branch && $user->canAccessBranch($branch), 403);
        }

        $transactions = Transaction::query()
            ->accessibleBy($user)
            ->with(['branch:id,name', 'cashier:id,name', 'payment'])
            ->when($branchId !== null, fn (Builder $query): Builder => $query->where('branch_id', $branchId))
            ->when(
                $filters['date_from'] ?? null,
                fn (Builder $query, string $date): Builder => $query->where('created_at', '>=', CarbonImmutable::parse($date)->startOfDay()),
            )
            ->when(
                $filters['date_to'] ?? null,
                fn (Builder $query, string $date): Builder => $query->where('created_at', '<=', CarbonImmutable::parse($date)->endOfDay()),
            )
            ->when(
                $filters['search'] ?? null,
                fn (Builder $query, string $search): Builder => $query->where('invoice_number', 'like', "%{$search}%"),
            )
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(20)
            ->withQueryString();

        return Inertia::render('Transactions/Index', [
            'transactions' => $transactions,
            'branches' => Branch::query()->accessibleBy($user)->orderBy('name')->get(['id', 'name']),
            'filters' => $filters,
        ]);
    }

    public function show(Transaction $transaction): Response
    {
        Gate::authorize('view', $transaction);

        $transaction->load([
            'branch',
            'cashier:id,name',
            'diningTable:id,name',
            'items.product:id,name',
            'payment',
        ]);

        return Inertia::render('Transactions/Show', [
            'transaction' => $transaction,
        ]);
    }

    public function store(StoreTransactionRequest $request, Branch $branch, TransactionService $transactionService): JsonResponse
    {
        $transaction = $transactionService->checkout($request->user(), $branch, $request->checkoutData());

        return response()->json(['transaction' => $transaction], 201);
    }
}
