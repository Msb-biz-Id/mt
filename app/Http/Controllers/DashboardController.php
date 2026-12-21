<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Invoice;
use App\Models\Outlet;
use App\Models\Project;
use App\Models\Spk;
use App\Models\VendorBill;
use App\Services\CashAccountService;
use App\Services\CostControlService;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function __invoke(Request $request, CashAccountService $cash, CostControlService $cost): Response
    {
        $user = $request->user();
        $isCustomer = $user->hasRole('customer');
        $isSpv = $user->hasRole('spv');

        $visibleProjectIds = Project::query()->forUser($user)->pluck('id');

        $outletsQuery = Outlet::query()->forUser($user)
            ->withCount([
                'projects as baru_count' => fn ($q) => $q->where('procurement_type', 'baru'),
                'projects as renovasi_count' => fn ($q) => $q->where('procurement_type', 'renovasi'),
                'projects as pengadaan_count' => fn ($q) => $q->where('procurement_type', 'pengadaan'),
            ]);

        $projects = Project::query()->forUser($user)
            ->with(['outlet:id,name,code', 'client:id,name'])
            ->withCount(['invoices', 'spks', 'basts', 'vendorBills'])
            ->latest()->limit(8)->get();

        $accounts = ($isCustomer || $isSpv) ? collect() : $cash->balances();

        $invoicesOverdue = Invoice::query()->whereIn('project_id', $visibleProjectIds)
            ->whereIn('status', ['draft', 'sent', 'partial', 'overdue'])
            ->whereDate('due_date', '<', now())->count();
        $billsOverdue = VendorBill::query()->whereIn('project_id', $visibleProjectIds)
            ->whereIn('status', ['open', 'partial', 'overdue'])
            ->whereDate('due_date', '<', now())->count();
        $spkPending = Spk::query()->whereIn('project_id', $visibleProjectIds)->where('status', 'terbit')->count();

        return Inertia::render('Dashboard', [
            'stats' => [
                'outlets' => (clone $outletsQuery)->count(),
                'projects' => count($visibleProjectIds),
                'outlets_by_type' => (clone $outletsQuery)->get(['id', 'baru_count', 'renovasi_count', 'pengadaan_count']),
                'total_kas' => $isCustomer ? null : (float) $accounts->sum('balance'),
                'invoices_overdue' => $invoicesOverdue,
                'bills_overdue' => $isCustomer ? null : $billsOverdue,
                'spk_pending' => $spkPending,
            ],
            'cost' => $user->can('finance.view_margin') ? $cost->globalSummary() : null,
            'accounts' => $accounts,
            'projects' => $projects,
        ]);
    }
}
