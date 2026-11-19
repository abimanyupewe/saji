<?php

namespace App\Http\Controllers;

use App\Models\Branch;
use App\Models\DiningTable;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Inertia\Inertia;
use Inertia\Response;

class PosController extends Controller
{
    public function index(Request $request): Response
    {
        $user = $request->user();

        abort_unless($user->hasRole('Owner', 'Admin', 'Cashier'), 403);

        $validated = $request->validate([
            'branch_id' => ['nullable', 'integer', 'exists:branches,id'],
        ]);

        $branches = Branch::query()
            ->accessibleBy($user)
            ->where('is_active', true)
            ->orderBy('name')
            ->get(['id', 'name']);

        $branchId = $validated['branch_id'] ?? $branches->first()?->id;
        $branch = $branchId === null ? null : $branches->firstWhere('id', $branchId);

        abort_if($branchId !== null && $branch === null, 403);

        /** @var Collection<int, Product> $products */
        $products = $branch === null
            ? collect()
            : $branch->products()
                ->with('category:id,name')
                ->where('is_active', true)
                ->orderBy('name')
                ->get(['id', 'category_id', 'name', 'description', 'price', 'image']);

        /** @var Collection<int, DiningTable> $tables */
        $tables = $branch === null
            ? collect()
            : $branch->diningTables()
                ->where('status', 'available')
                ->orderBy('name')
                ->get(['id', 'name', 'status']);

        return Inertia::render('POS/Index', [
            'branches' => $branches,
            'branch' => $branch,
            'products' => $products,
            'tables' => $tables,
        ]);
    }
}
