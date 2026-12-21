<?php

declare(strict_types=1);

namespace App\Http\Controllers\Accounting;

use App\Http\Controllers\Controller;
use App\Models\AccountingPeriod;
use App\Models\DepreciationEntry;
use App\Models\FixedAsset;
use App\Models\Tax;
use App\Services\ClosingService;
use App\Services\DepreciationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class PeriodController extends Controller
{
    public function index(Request $request): Response
    {
        abort_unless($request->user()->can('accounting.period.close') || $request->user()->can('accounting.report.view'), 403);

        return Inertia::render('Accounting/Periods/Index', [
            'periods' => AccountingPeriod::query()->latest('start_date')->get(),
            'assets' => FixedAsset::query()->orderBy('code')->get(),
            'depreciations' => DepreciationEntry::query()->with('asset:id,code,name,project_id')->latest('date')->limit(30)->get(),
            'taxes' => Tax::query()->with('account:id,code,name')->get(),
            'canClose' => $request->user()->can('accounting.period.close'),
            'canManageTaxAsset' => $request->user()->can('accounting.tax.manage'),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        abort_unless($request->user()->can('accounting.period.close'), 403);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after_or_equal:start_date'],
        ]);
        AccountingPeriod::firstOrCreate(['start_date' => $data['start_date'], 'end_date' => $data['end_date']], ['name' => $data['name'], 'status' => 'open']);

        return back()->with('success', 'Periode dibuat.');
    }

    public function close(Request $request, AccountingPeriod $period, ClosingService $closing): RedirectResponse
    {
        abort_unless($request->user()->can('accounting.period.close'), 403);
        try {
            $entry = $closing->close($period, $request->user()->id);
        } catch (\Throwable $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Periode '.$period->name.' ditutup. Jurnal penutup '.$entry->number);
    }

    public function reopen(Request $request, AccountingPeriod $period, ClosingService $closing): RedirectResponse
    {
        abort_unless($request->user()->can('accounting.period.close'), 403);
        $closing->reopen($period);

        return back()->with('success', 'Periode dibuka kembali.');
    }

    public function storeAsset(Request $request): RedirectResponse
    {
        abort_unless($request->user()->can('accounting.tax.manage'), 403);
        $data = $request->validate([
            'code' => ['required', 'string', 'max:32', 'unique:fixed_assets,code'],
            'name' => ['required', 'string', 'max:255'],
            'category' => ['nullable', 'string', 'max:255'],
            'acquisition_date' => ['required', 'date'],
            'acquisition_cost' => ['required', 'numeric', 'min:0'],
            'salvage_value' => ['nullable', 'numeric', 'min:0'],
            'useful_life_months' => ['required', 'integer', 'min:1'],
            'project_id' => ['nullable', 'exists:projects,id'],
        ]);
        $data['salvage_value'] = $data['salvage_value'] ?? 0;
        $data['method'] = 'straight_line';
        $data['accumulated_depreciation'] = 0;
        $data['book_value'] = $data['acquisition_cost'];
        $data['status'] = 'aktif';
        FixedAsset::create($data);

        return back()->with('success', 'Aset tetap ditambahkan.');
    }

    public function runDepreciation(Request $request, AccountingPeriod $period, DepreciationService $depreciation): RedirectResponse
    {
        abort_unless($request->user()->can('accounting.tax.manage'), 403);
        try {
            $count = $depreciation->runForPeriod($period, $request->user()->id);
        } catch (\Throwable $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', "Penyusutan diproses untuk {$count} aset.");
    }

    public function storeTax(Request $request): RedirectResponse
    {
        abort_unless($request->user()->can('accounting.tax.manage'), 403);
        Tax::create($request->validate([
            'code' => ['required', 'string', 'max:16', 'unique:taxes,code'],
            'name' => ['required', 'string', 'max:255'],
            'rate_percent' => ['required', 'numeric', 'min:0', 'max:100'],
            'type' => ['required', Rule::in(['ppn_masukan', 'ppn_keluaran', 'pph'])],
            'account_id' => ['nullable', 'exists:chart_of_accounts,id'],
        ]) + ['is_active' => true]);

        return back()->with('success', 'Pajak ditambahkan.');
    }
}
