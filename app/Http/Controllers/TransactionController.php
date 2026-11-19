<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreTransactionRequest;
use App\Models\Branch;
use App\Services\TransactionService;
use Illuminate\Http\JsonResponse;

class TransactionController extends Controller
{
    public function store(StoreTransactionRequest $request, Branch $branch, TransactionService $transactionService): JsonResponse
    {
        $transaction = $transactionService->checkout($request->user(), $branch, $request->validated());

        return response()->json(['transaction' => $transaction], 201);
    }
}
