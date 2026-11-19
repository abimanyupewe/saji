<?php

namespace App\Http\Controllers;

use App\Models\Branch;
use App\Services\ReportService;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function index(Request $request, ReportService $reports): Response
    {
        $validated = $request->validate([
            'branch_id' => ['nullable', 'integer', Rule::exists('branches', 'id')],
        ]);

        $user = $request->user();
        $branchId = $validated['branch_id'] ?? null;

        if ($branchId !== null) {
            $branch = Branch::query()->whereKey($branchId)->first();

            abort_unless($branch instanceof Branch && $user->canAccessBranch($branch), 403);
        }

        $today = CarbonImmutable::now();

        return Inertia::render('Dashboard', [
            'branches' => Branch::query()->accessibleBy($user)->orderBy('name')->get(['id', 'name']),
            'filters' => ['branch_id' => $branchId],
            'today' => $reports->summary($user, $branchId, $today, $today),
            'month' => $reports->summary($user, $branchId, $today->startOfMonth(), $today),
            'recentTransactions' => $reports->recentTransactions($user, $branchId),
        ]);
    }
}
