<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Bank;
use App\Models\BankAccount;
use App\Models\BankReconciliation;
use App\Models\CashAccount;
use App\Models\Transaction;
use App\Services\CashAccountService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class BankController extends Controller
{
    public function index(Request $request, CashAccountService $cash): Response
    {
        abort_unless($request->user()->can('bank.manage') || $request->user()->can('finance.view'), 403);

        return Inertia::render('Banks/Index', [
            'banks' => Bank::query()->with(['accounts' => fn ($q) => $q->orderBy('purpose')])->orderBy('name')->get(),
            'cashAccounts' => $cash->balances(),
            'reconciliations' => BankReconciliation::query()->with('bankAccount.bank:id,short_name')->latest('period_end')->limit(20)->get(),
            'canManage' => $request->user()->can('bank.manage'),
            'canReconcile' => $request->user()->can('bank.reconcile'),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        abort_unless($request->user()->can('bank.manage'), 403);
        Bank::create($request->validate([
            'code' => ['required', 'string', 'max:16', 'unique:banks,code'],
            'name' => ['required', 'string', 'max:255'],
            'short_name' => ['nullable', 'string', 'max:16'],
            'notes' => ['nullable', 'string'],
        ]) + ['is_active' => true]);

        return back()->with('success', 'Bank ditambahkan.');
    }

    public function storeAccount(Request $request): RedirectResponse
    {
        abort_unless($request->user()->can('bank.manage'), 403);
        $data = $request->validate([
            'bank_id' => ['required', 'exists:banks,id'],
            'account_name' => ['required', 'string', 'max:255'],
            'account_number' => ['required', 'string', 'max:48'],
            'purpose' => ['required', Rule::in(['operasional', 'proyek', 'giro', 'payroll', 'vendor', 'escrow'])],
            'opening_balance' => ['nullable', 'numeric', 'min:0'],
            'opening_date' => ['nullable', 'date'],
        ]);

        $bankAccount = BankAccount::create($data + ['currency' => 'IDR', 'is_active' => true]);
        CashAccount::firstOrCreate(
            ['name' => $bankAccount->account_name.' - '.$bankAccount->account_number],
            ['type' => 'bank', 'bank_account_id' => $bankAccount->id, 'opening_balance' => $data['opening_balance'] ?? 0, 'opening_date' => $data['opening_date'] ?? null],
        );

        return back()->with('success', 'Rekening ditambahkan.');
    }

    public function storeReconciliation(Request $request, CashAccountService $cash): RedirectResponse
    {
        abort_unless($request->user()->can('bank.reconcile'), 403);
        $data = $request->validate([
            'bank_account_id' => ['required', 'exists:bank_accounts,id'],
            'period_start' => ['required', 'date'],
            'period_end' => ['required', 'date', 'after_or_equal:period_start'],
            'statement_balance' => ['required', 'numeric'],
            'note' => ['nullable', 'string'],
        ]);

        $cashAccount = CashAccount::query()->where('bank_account_id', $data['bank_account_id'])->first();
        $systemBalance = $cashAccount ? $cash->balanceAt($cashAccount, $data['period_end']) : 0.0;
        $selisih = round((float) $data['statement_balance'] - $systemBalance, 2);

        BankReconciliation::create([
            'bank_account_id' => $data['bank_account_id'],
            'period_start' => $data['period_start'],
            'period_end' => $data['period_end'],
            'statement_balance' => $data['statement_balance'],
            'system_balance' => $systemBalance,
            'status' => $selisih === 0.0 ? 'selesai' : 'draft',
            'note' => $data['note'] ?? null,
            'reconciled_by' => $request->user()->id,
            'reconciled_at' => now(),
        ]);

        return back()->with('success', $selisih === 0.0 ? 'Rekonsiliasi seimbang.' : 'Rekonsiliasi disimpan dengan selisih Rp '.number_format(abs($selisih), 0, ',', '.'));
    }

    public function cashAccounts(Request $request, CashAccountService $cash): Response
    {
        abort_unless($request->user()->can('finance.view') || $request->user()->can('finance.manage'), 403);

        return Inertia::render('CashAccounts/Index', [
            'accounts' => $cash->balances(),
            'transactions' => Transaction::query()
                ->with(['cashAccount:id,name', 'category:id,name', 'project:id,code,title'])
                ->latest('date')->limit(30)->get(),
            'canManage' => $request->user()->can('cashaccount.manage'),
        ]);
    }

    public function storeCashAccount(Request $request): RedirectResponse
    {
        abort_unless($request->user()->can('cashaccount.manage'), 403);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'type' => ['required', Rule::in(['kas_tunai', 'bank', 'e_wallet'])],
            'bank_account_id' => ['nullable', 'exists:bank_accounts,id'],
            'opening_balance' => ['nullable', 'numeric', 'min:0'],
            'opening_date' => ['nullable', 'date'],
        ]);
        CashAccount::create($data + ['is_active' => true]);

        return back()->with('success', 'Akun kas/bank ditambahkan.');
    }
}
