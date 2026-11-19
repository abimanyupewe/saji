<?php

namespace App\Http\Controllers;

use App\Http\Requests\DiningTable\StoreDiningTableRequest;
use App\Http\Requests\DiningTable\UpdateDiningTableRequest;
use App\Models\Branch;
use App\Models\DiningTable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class DiningTableController extends Controller
{
    public function index(Branch $branch): Response
    {
        Gate::authorize('viewAny', [DiningTable::class, $branch]);

        $tables = $branch->diningTables()
            ->withCount('transactions')
            ->orderBy('name')
            ->paginate(20);

        return Inertia::render('Tables/Index', [
            'branch' => $branch,
            'tables' => $tables,
        ]);
    }

    public function create(Branch $branch): Response
    {
        Gate::authorize('create', [DiningTable::class, $branch]);

        return Inertia::render('Tables/Create', [
            'branch' => $branch,
        ]);
    }

    public function store(StoreDiningTableRequest $request, Branch $branch): RedirectResponse
    {
        $branch->diningTables()->create($request->validated());

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Meja berhasil dibuat.']);

        return to_route('branches.tables.index', $branch);
    }

    public function edit(Branch $branch, DiningTable $diningTable): Response
    {
        Gate::authorize('update', $diningTable);

        return Inertia::render('Tables/Edit', [
            'branch' => $branch,
            'table' => $diningTable,
        ]);
    }

    public function update(UpdateDiningTableRequest $request, Branch $branch, DiningTable $diningTable): RedirectResponse
    {
        $diningTable->update($request->validated());

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Meja berhasil diperbarui.']);

        return to_route('branches.tables.index', $branch);
    }
}
