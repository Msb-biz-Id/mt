<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\CashAccount;
use App\Models\Category;
use App\Models\Contract;
use App\Models\ContractTerm;
use App\Models\Payment;
use App\Models\Project;
use App\Models\Transaction;
use App\Models\Vendor;
use App\Services\AutoPostingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class ContractController extends Controller
{
    public function index(Request $request): Response
    {
        abort_unless($request->user()->can('contract.view'), 403);
        abort_if($request->user()->hasRole('customer'), 403);

        $query = Contract::query()
            ->with(['project:id,code,title,procurement_type', 'vendor:id,name', 'terms'])
            ->withSum('payments as paid_total', 'amount');

        if ($request->user()->hasRole('customer')) {
            abort(403);
        }
        $ids = Project::query()->forUser($request->user())->pluck('id');
        $query->whereIn('project_id', $ids);
        if ($kind = $request->string('kind')->toString()) {
            $query->where('kind', $kind);
        }

        return Inertia::render('Contracts/Index', [
            'contracts' => $query->latest()->paginate(15)->withQueryString(),
            'filters' => $request->only(['kind']),
            'projects' => Project::query()->forUser($request->user())->orderBy('title')->get(['id', 'code', 'title']),
            'vendors' => Vendor::query()->orderBy('name')->get(['id', 'name', 'type']),
            'canManage' => $request->user()->can('contract.manage'),
            'canPay' => $request->user()->can('payment.record'),
            'cashAccounts' => CashAccount::query()->where('is_active', true)->orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        abort_unless($request->user()->can('contract.manage'), 403);
        $data = $request->validate([
            'project_id' => ['required', 'exists:projects,id'],
            'vendor_id' => ['required', 'exists:vendors,id'],
            'kind' => ['required', Rule::in(['vendor', 'fabrikasi', 'hpl', 'banner', 'pengadaan'])],
            'title' => ['required', 'string', 'max:255'],
            'total_value' => ['required', 'numeric', 'min:0'],
            'fee_percent' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'terms' => ['nullable', 'array'],
            'terms.*.name' => ['required_with:terms', 'string', 'max:255'],
            'terms.*.percent' => ['required_with:terms', 'numeric', 'min:0', 'max:100'],
        ]);

        $contract = Contract::create([
            'project_id' => $data['project_id'],
            'vendor_id' => $data['vendor_id'],
            'kind' => $data['kind'],
            'title' => $data['title'],
            'total_value' => $data['total_value'],
            'fee_percent' => $data['fee_percent'] ?? 0,
            'status' => 'aktif',
            'approved_at' => now(),
        ]);

        foreach ($data['terms'] ?? [] as $i => $term) {
            ContractTerm::create([
                'contract_id' => $contract->id,
                'sequence' => $i + 1,
                'name' => $term['name'],
                'percent' => $term['percent'],
                'amount' => round((float) $data['total_value'] * (float) $term['percent'] / 100, 2),
            ]);
        }

        return back()->with('success', 'Kontrak '.$contract->title.' dibuat.');
    }

    public function show(Request $request, Contract $contract): Response
    {
        abort_unless($request->user()->can('contract.view'), 403);

        $contract->load(['project.outlet:id,name,code', 'project:id,code,title,outlet_id,client_id,procurement_type', 'vendor', 'terms', 'payments.term:id,name,sequence']);

        return Inertia::render('Contracts/Show', [
            'contract' => $contract,
            'canManage' => $request->user()->can('contract.manage'),
            'canPay' => $request->user()->can('payment.record'),
            'cashAccounts' => CashAccount::query()->where('is_active', true)->orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function pay(Request $request, Contract $contract, AutoPostingService $posting): RedirectResponse
    {
        abort_unless($request->user()->can('payment.record'), 403);
        $data = $request->validate([
            'date' => ['required', 'date'],
            'amount' => ['required', 'numeric', 'min:1'],
            'term_id' => ['nullable', 'exists:contract_terms,id'],
            'cash_account_id' => ['nullable', 'exists:cash_accounts,id'],
            'reference' => ['nullable', 'string', 'max:64'],
            'note' => ['nullable', 'string'],
        ]);

        $cashId = $data['cash_account_id'] ?? CashAccount::query()->where('is_active', true)->value('id');
        abort_if(! $cashId, 422, 'Belum ada akun kas/bank aktif.');

        $category = Category::query()->where('code', 'OUT-SUB')->first();
        $txn = Transaction::create([
            'project_id' => $contract->project_id,
            'cash_account_id' => $cashId,
            'date' => $data['date'],
            'type' => 'keluar',
            'category_id' => $category?->id,
            'amount' => $data['amount'],
            'description' => 'Pembayaran kontrak '.$contract->title,
            'reference_no' => $data['reference'] ?? null,
            'vendor_id' => $contract->vendor_id,
            'created_by' => $request->user()->id,
            'updated_by' => $request->user()->id,
        ]);
        $posting->postTransaction($txn);

        Payment::create([
            'contract_id' => $contract->id,
            'term_id' => $data['term_id'] ?? null,
            'transaction_id' => $txn->id,
            'date' => $data['date'],
            'amount' => $data['amount'],
            'direction' => 'out',
            'reference' => $data['reference'] ?? null,
            'note' => $data['note'] ?? null,
        ]);

        return back()->with('success', 'Pembayaran kontrak dicatat (kas keluar & jurnal otomatis).');
    }
}
