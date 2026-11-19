<?php

namespace App\Http\Controllers;

use App\Http\Requests\Product\StoreProductRequest;
use App\Http\Requests\Product\UpdateProductRequest;
use App\Models\Branch;
use App\Models\Product;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class ProductController extends Controller
{
    public function index(Request $request, Branch $branch): Response
    {
        Gate::authorize('viewAny', [Product::class, $branch]);

        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'category_id' => ['nullable', 'integer'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $products = $branch->products()
            ->with('category:id,name')
            ->when($filters['search'] ?? null, fn (Builder $query, string $search): Builder => $query->where('name', 'like', "%{$search}%"))
            ->when($filters['category_id'] ?? null, fn (Builder $query, int $categoryId): Builder => $query->where('category_id', $categoryId))
            ->when(
                array_key_exists('is_active', $filters),
                fn (Builder $query): Builder => $query->where('is_active', (bool) $filters['is_active']),
            )
            ->orderBy('name')
            ->paginate(20)
            ->withQueryString();

        return Inertia::render('Products/Index', [
            'branch' => $branch,
            'products' => $products,
            'categories' => $branch->categories()->orderBy('name')->get(['id', 'name']),
            'filters' => $filters,
        ]);
    }

    public function create(Branch $branch): Response
    {
        Gate::authorize('create', [Product::class, $branch]);

        return Inertia::render('Products/Create', [
            'branch' => $branch,
            'categories' => $branch->categories()->orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function store(StoreProductRequest $request, Branch $branch): RedirectResponse
    {
        $branch->products()->create([
            ...$request->validated(),
            'is_active' => $request->boolean('is_active', true),
        ]);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Produk berhasil dibuat.']);

        return to_route('branches.products.index', $branch);
    }

    public function edit(Branch $branch, Product $product): Response
    {
        Gate::authorize('update', $product);

        return Inertia::render('Products/Edit', [
            'branch' => $branch,
            'product' => $product,
            'categories' => $branch->categories()->orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function update(UpdateProductRequest $request, Branch $branch, Product $product): RedirectResponse
    {
        $product->update($request->validated());

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Produk berhasil diperbarui.']);

        return to_route('branches.products.index', $branch);
    }
}
