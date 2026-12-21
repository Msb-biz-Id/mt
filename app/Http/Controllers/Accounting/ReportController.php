<?php

declare(strict_types=1);

namespace App\Http\Controllers\Accounting;

use App\Http\Controllers\Controller;
use App\Models\AccountingPeriod;
use App\Models\FixedAsset;
use App\Models\Tax;
use App\Services\LedgerService;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ReportController extends Controller
{
    public function trialBalance(Request $request, LedgerService $ledger): Response
    {
        abort_unless($request->user()->can('accounting.report.view'), 403);
        $rows = $ledger->trialBalance($request->input('start'), $request->input('end'));

        return Inertia::render('Accounting/Reports/TrialBalance', [
            'rows' => $rows,
            'totals' => ['debit' => (float) $rows->sum('debit'), 'credit' => (float) $rows->sum('credit')],
            'filters' => $request->only(['start', 'end']),
        ]);
    }

    public function balanceSheet(Request $request, LedgerService $ledger): Response
    {
        abort_unless($request->user()->can('accounting.report.view'), 403);

        return Inertia::render('Accounting/Reports/BalanceSheet', [
            'report' => $ledger->balanceSheet($request->input('end')),
            'filters' => $request->only(['end']),
        ]);
    }

    public function incomeStatement(Request $request, LedgerService $ledger): Response
    {
        abort_unless($request->user()->can('accounting.report.view'), 403);

        return Inertia::render('Accounting/Reports/IncomeStatement', [
            'report' => $ledger->incomeStatement($request->input('start'), $request->input('end')),
            'filters' => $request->only(['start', 'end']),
        ]);
    }

    public function periods(Request $request): Response
    {
        abort_unless($request->user()->can('accounting.period.close') || $request->user()->can('accounting.report.view'), 403);

        return Inertia::render('Accounting/Periods/Index', [
            'periods' => AccountingPeriod::query()->latest('start_date')->get(),
            'assets' => FixedAsset::query()->orderBy('code')->get(),
            'taxes' => Tax::query()->with('account:id,code,name')->get(),
            'canClose' => $request->user()->can('accounting.period.close'),
        ]);
    }
}
