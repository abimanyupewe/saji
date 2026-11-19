<?php

namespace App\Http\Controllers;

use App\Http\Requests\Category\StoreCategoryRequest;
use App\Http\Requests\Category\UpdateCategoryRequest;
use App\Models\Branch;
use App\Models\Category;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class CategoryController extends Controller
{
    public function index(Branch $branch): Response
    {
        Gate::authorize('viewAny', [Category::class, $branch]);

        $categories = $branch->categories()
            ->withCount('products')
            ->orderBy('name')
            ->paginate(20);

        return Inertia::render('Categories/Index', [
            'branch' => $branch,
            'categories' => $categories,
        ]);
    }

    public function create(Branch $branch): Response
    {
        Gate::authorize('create', [Category::class, $branch]);

        return Inertia::render('Categories/Create', [
            'branch' => $branch,
        ]);
    }

    public function store(StoreCategoryRequest $request, Branch $branch): RedirectResponse
    {
        $branch->categories()->create($request->validated());

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Kategori berhasil dibuat.']);

        return to_route('branches.categories.index', $branch);
    }

    public function edit(Branch $branch, Category $category): Response
    {
        Gate::authorize('update', $category);

        return Inertia::render('Categories/Edit', [
            'branch' => $branch,
            'category' => $category,
        ]);
    }

    public function update(UpdateCategoryRequest $request, Branch $branch, Category $category): RedirectResponse
    {
        $category->update($request->validated());

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Kategori berhasil diperbarui.']);

        return to_route('branches.categories.index', $branch);
    }

    public function destroy(Branch $branch, Category $category): RedirectResponse
    {
        Gate::authorize('delete', $category);

        if ($category->products()->exists()) {
            throw ValidationException::withMessages([
                'category' => 'Kategori masih digunakan oleh produk.',
            ]);
        }

        $category->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Kategori berhasil dihapus.']);

        return to_route('branches.categories.index', $branch);
    }
}
