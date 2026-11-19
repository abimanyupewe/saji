<?php

namespace App\Http\Controllers;

use App\Http\Requests\ReportRequest;
use App\Models\Branch;
use App\Services\ReportService;
use Carbon\CarbonImmutable;
use Inertia\Inertia;
use Inertia\Response;

class ReportController extends Controller
{
    public function index(ReportRequest $request, ReportService $reports): Response
    {
        $filters = $request->validated();
        $user = $request->user();
        $branchId = $filters['branch_id'] ?? null;

        if ($branchId !== null) {
            $branch = Branch::query()->whereKey($branchId)->first();

            abort_unless($branch instanceof Branch && $user->canAccessBranch($branch), 403);
        }

        $from = CarbonImmutable::parse($filters['date_from'] ?? CarbonImmutable::now()->startOfMonth()->toDateString());
        $to = CarbonImmutable::parse($filters['date_to'] ?? CarbonImmutable::now()->toDateString());

        return Inertia::render('Reports/Index', [
            'branches' => Branch::query()->accessibleBy($user)->orderBy('name')->get(['id', 'name']),
            'filters' => [
                'branch_id' => $branchId,
                'date_from' => $from->toDateString(),
                'date_to' => $to->toDateString(),
            ],
            'summary' => $reports->summary($user, $branchId, $from, $to),
            'dailySales' => $reports->dailySales($user, $branchId, $from, $to),
        ]);
    }
}
