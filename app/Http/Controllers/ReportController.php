<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Invoice;
use App\Models\VendorBill;
use App\Services\CostControlService;
use App\Services\LedgerService;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ReportController extends Controller
{
    public function index(Request $request, CostControlService $cost, LedgerService $ledger): Response
    {
        abort_unless($request->user()->can('report.view'), 403);

        $arAging = Invoice::query()->whereIn('status', ['draft', 'sent', 'partial', 'approved', 'overdue'])
            ->selectRaw("SUM(CASE WHEN due_date >= date('now') THEN subtotal - paid_amount ELSE 0 END) as current,
                SUM(CASE WHEN due_date < date('now') AND due_date >= date('now','-30 day') THEN subtotal - paid_amount ELSE 0 END) as d30,
                SUM(CASE WHEN due_date < date('now','-30 day') THEN subtotal - paid_amount ELSE 0 END) as d60")
            ->first();

        return Inertia::render('Reports/Index', [
            'cost' => $cost->globalSummary(),
            'income' => $ledger->incomeStatement($request->input('start'), $request->input('end')),
            'arAging' => $arAging,
            'overdueBills' => VendorBill::query()->whereIn('status', ['open', 'partial', 'overdue'])->whereDate('due_date', '<', now())->with('vendor:id,name')->orderBy('due_date')->get(),
            'filters' => $request->only(['start', 'end']),
        ]);
    }
}
