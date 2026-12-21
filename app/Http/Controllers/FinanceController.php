<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\BudgetItem;
use App\Models\Category;
use App\Models\Project;
use App\Models\Transaction;
use App\Services\ActivityLogger;
use App\Services\AutoPostingService;
use App\Services\CashAccountService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class FinanceController extends Controller
{
    public function index(Request $request, CashAccountService $cash): Response
    {
        abort_unless($request->user()->can('finance.view') || $request->user()->can('finance.manage'), 403);

        $projectIds = Project::query()->forUser($request->user())->pluck('id');
        $query = Transaction::query()
            ->whereIn('project_id', $projectIds)
            ->with(['project:id,code,title,outlet_id', 'project.outlet:id,name', 'cashAccount:id,name,type', 'category:id,name,cost_group', 'vendor:id,name'])
            ->latest('date');

        if ($projectId = $request->integer('project_id')) {
            $query->where('project_id', $projectId);
        }
        if ($type = $request->string('type')->toString()) {
            $query->where('type', $type);
        }
        if ($month = $request->string('month')->toString()) {
            $query->whereYear('date', substr($month, 0, 4))->whereMonth('date', substr($month, 5, 2));
        }
        if ($search = $request->string('search')->toString()) {
            $query->where('description', 'like', "%{$search}%");
        }

        $filtered = Transaction::query()
            ->when($projectId, fn ($q) => $q->where('project_id', $projectId))
            ->when($type, fn ($q) => $q->where('type', $type))
            ->when($month, fn ($q) => $q->whereYear('date', substr($month, 0, 4))->whereMonth('date', substr($month, 5, 2)));

        return Inertia::render('Finance/Index', [
            'transactions' => $query->paginate(20)->withQueryString(),
            'filters' => $request->only(['project_id', 'type', 'month', 'search']),
            'projects' => Project::query()->forUser($request->user())->orderBy('title')->get(['id', 'code', 'title']),
            'categories' => Category::query()->where('is_active', true)->orderBy('type')->orderBy('name')->get(),
            'cashAccounts' => $cash->balances(),
            'summary' => [
                'masuk' => (float) (clone $filtered)->where('type', 'masuk')->sum('amount'),
                'keluar' => (float) (clone $filtered)->where('type', 'keluar')->sum('amount'),
                'transfer' => (float) (clone $filtered)->where('type', 'transfer')->sum('amount'),
            ],
            'canManage' => $request->user()->can('finance.manage'),
            'canTransfer' => $request->user()->can('finance.transfer'),
        ]);
    }

    public function store(Request $request, AutoPostingService $posting): RedirectResponse
    {
        abort_unless($request->user()->can('finance.manage'), 403);
        $data = $request->validate([
            'project_id' => ['nullable', 'exists:projects,id'],
            'cash_account_id' => ['required', 'exists:cash_accounts,id'],
            'date' => ['required', 'date'],
            'type' => ['required', Rule::in(['masuk', 'keluar'])],
            'category_id' => ['required', 'exists:categories,id'],
            'amount' => ['required', 'numeric', 'min:1'],
            'description' => ['required', 'string', 'max:255'],
            'reference_no' => ['nullable', 'string', 'max:64'],
            'budget_item_id' => ['nullable', 'exists:budget_items,id'],
            'vendor_id' => ['nullable', 'exists:vendors,id'],
            'receipt_path' => ['nullable', 'string', 'max:255'],
        ]);

        $txn = Transaction::create($data + [
            'is_small_expense' => (float) $data['amount'] <= 50000,
            'created_by' => $request->user()->id,
            'updated_by' => $request->user()->id,
        ]);

        $posting->postTransaction($txn);
        app(ActivityLogger::class)->log('transaction.create', 'Transaksi: '.$txn->description, $txn, ['amount' => $txn->amount], $request);

        $warning = null;
        if ($data['type'] === 'keluar' && ! empty($data['budget_item_id'])) {
            $budget = BudgetItem::find($data['budget_item_id']);
            if ($budget) {
                $spent = (float) Transaction::query()->where('budget_item_id', $budget->id)->where('type', 'keluar')->sum('amount');
                if ($spent > (float) $budget->budget_amount) {
                    $warning = 'PERINGATAN: item '.$budget->name.' sudah OVERBUDGET ('.$spent.' > '.$budget->budget_amount.').';
                }
            }
        }

        return back()->with('success', $warning ? 'Transaksi disimpan. '.$warning : 'Transaksi disimpan & dijurnal otomatis.');
    }

    public function update(Request $request, Transaction $transaction): RedirectResponse
    {
        abort_unless($request->user()->can('finance.manage'), 403);
        $data = $request->validate([
            'project_id' => ['nullable', 'exists:projects,id'],
            'cash_account_id' => ['required', 'exists:cash_accounts,id'],
            'date' => ['required', 'date'],
            'type' => ['required', Rule::in(['masuk', 'keluar'])],
            'category_id' => ['required', 'exists:categories,id'],
            'amount' => ['required', 'numeric', 'min:1'],
            'description' => ['required', 'string', 'max:255'],
        ]);
        $transaction->update($data + ['updated_by' => $request->user()->id]);

        return back()->with('success', 'Transaksi diperbarui.');
    }

    public function destroy(Request $request, Transaction $transaction): RedirectResponse
    {
        abort_unless($request->user()->can('finance.manage'), 403);
        $transaction->update(['updated_by' => $request->user()->id]);
        $transaction->delete();
        app(ActivityLogger::class)->log('transaction.delete', 'Transaksi dihapus: '.$transaction->description, $transaction, [], $request);

        return back()->with('success', 'Transaksi dihapus (soft delete).');
    }

    public function transfer(Request $request): RedirectResponse
    {
        abort_unless($request->user()->can('finance.transfer'), 403);
        $data = $request->validate([
            'from_account_id' => ['required', 'exists:cash_accounts,id'],
            'to_account_id' => ['required', 'different:from_account_id', 'exists:cash_accounts,id'],
            'date' => ['required', 'date'],
            'amount' => ['required', 'numeric', 'min:1'],
            'description' => ['required', 'string', 'max:255'],
        ]);

        DB::transaction(function () use ($data, $request) {
            $group = (int) Transaction::query()->max('transfer_group_id') + 1;
            Transaction::create([
                'cash_account_id' => $data['from_account_id'],
                'date' => $data['date'],
                'type' => 'transfer',
                'amount' => $data['amount'],
                'description' => 'Transfer keluar: '.$data['description'],
                'transfer_group_id' => $group,
                'counterpart_account_id' => $data['to_account_id'],
                'created_by' => $request->user()->id,
                'updated_by' => $request->user()->id,
            ]);
            Transaction::create([
                'cash_account_id' => $data['to_account_id'],
                'date' => $data['date'],
                'type' => 'masuk',
                'amount' => $data['amount'],
                'description' => 'Transfer masuk: '.$data['description'],
                'transfer_group_id' => $group,
                'counterpart_account_id' => $data['from_account_id'],
                'created_by' => $request->user()->id,
                'updated_by' => $request->user()->id,
            ]);
        });

        return back()->with('success', 'Transfer antar akun dicatat.');
    }
}
