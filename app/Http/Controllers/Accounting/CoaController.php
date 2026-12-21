<?php

declare(strict_types=1);

namespace App\Http\Controllers\Accounting;

use App\Http\Controllers\Controller;
use App\Models\ChartOfAccount;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class CoaController extends Controller
{
    public function index(Request $request): Response
    {
        abort_unless($request->user()->can('accounting.report.view') || $request->user()->can('accounting.coa.manage'), 403);

        return Inertia::render('Accounting/Coa/Index', [
            'accounts' => ChartOfAccount::query()->orderBy('code')->get(),
            'canManage' => $request->user()->can('accounting.coa.manage'),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        abort_unless($request->user()->can('accounting.coa.manage'), 403);
        ChartOfAccount::create($request->validate([
            'code' => ['required', 'string', 'max:24', 'unique:chart_of_accounts,code'],
            'name' => ['required', 'string', 'max:255'],
            'type' => ['required', Rule::in(['aset', 'kewajiban', 'ekuitas', 'pendapatan', 'hpp', 'beban', 'pendapatan_lain', 'beban_lain'])],
            'normal_balance' => ['required', Rule::in(['debit', 'kredit'])],
            'parent_id' => ['nullable', 'exists:chart_of_accounts,id'],
            'is_header' => ['boolean'],
            'description' => ['nullable', 'string'],
        ]) + ['is_active' => true]);

        return back()->with('success', 'Akun ditambahkan.');
    }

    public function update(Request $request, ChartOfAccount $account): RedirectResponse
    {
        abort_unless($request->user()->can('accounting.coa.manage'), 403);
        $account->update($request->validate([
            'name' => ['required', 'string', 'max:255'],
            'type' => ['required', Rule::in(['aset', 'kewajiban', 'ekuitas', 'pendapatan', 'hpp', 'beban', 'pendapatan_lain', 'beban_lain'])],
            'normal_balance' => ['required', Rule::in(['debit', 'kredit'])],
            'is_active' => ['boolean'],
            'description' => ['nullable', 'string'],
        ]));

        return back()->with('success', 'Akun diperbarui.');
    }
}
