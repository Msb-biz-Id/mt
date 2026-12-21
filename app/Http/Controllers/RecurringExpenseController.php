<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\CashAccount;
use App\Models\Category;
use App\Models\Project;
use App\Models\RecurringExpense;
use App\Services\RecurringExpenseService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class RecurringExpenseController extends Controller
{
    public function index(Request $request): Response
    {
        abort_unless($request->user()->can('finance.view') || $request->user()->can('finance.manage'), 403);

        return Inertia::render('Recurring/Index', [
            'items' => RecurringExpense::query()->with(['project:id,code,title', 'category:id,name', 'cashAccount:id,name'])->latest()->get(),
            'projects' => Project::query()->forUser($request->user())->orderBy('title')->get(['id', 'code', 'title']),
            'categories' => Category::query()->where('type', 'keluar')->where('is_active', true)->orderBy('name')->get(['id', 'name']),
            'cashAccounts' => CashAccount::query()->where('is_active', true)->orderBy('name')->get(['id', 'name']),
            'canManage' => $request->user()->can('finance.manage'),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        abort_unless($request->user()->can('finance.manage'), 403);
        RecurringExpense::create($request->validate([
            'name' => ['required', 'string', 'max:255'],
            'project_id' => ['nullable', 'exists:projects,id'],
            'category_id' => ['required', 'exists:categories,id'],
            'cash_account_id' => ['required', 'exists:cash_accounts,id'],
            'amount' => ['required', 'numeric', 'min:1'],
            'frequency' => ['required', Rule::in(['weekly', 'monthly', 'yearly'])],
            'next_run_date' => ['required', 'date'],
            'notes' => ['nullable', 'string'],
        ]) + ['is_active' => true]);

        return back()->with('success', 'Biaya rutin ditambahkan.');
    }

    public function toggle(Request $request, RecurringExpense $recurring): RedirectResponse
    {
        abort_unless($request->user()->can('finance.manage'), 403);
        $recurring->update(['is_active' => ! $recurring->is_active]);

        return back()->with('success', 'Status diubah.');
    }

    public function run(Request $request, RecurringExpenseService $service): RedirectResponse
    {
        abort_unless($request->user()->can('finance.manage'), 403);
        $count = $service->runDue();

        return back()->with('success', "Selesai: {$count} transaksi rutin dibuat.");
    }
}
