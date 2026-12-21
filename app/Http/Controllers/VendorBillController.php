<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Project;
use App\Models\Vendor;
use App\Models\VendorBill;
use App\Models\VendorBillPayment;
use App\Services\AutoPostingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class VendorBillController extends Controller
{
    public function index(Request $request): Response
    {
        abort_unless($request->user()->can('finance.view') || $request->user()->can('finance.manage'), 403);

        $projectIds = Project::query()->forUser($request->user())->pluck('id');
        $bills = VendorBill::query()->whereIn('project_id', $projectIds)
            ->with(['vendor:id,name', 'project:id,code,title'])
            ->withCount('payments')
            ->latest('due_date')->paginate(20);

        $bills->through(fn (VendorBill $bill) => $bill->setAttribute('remaining', $bill->remaining()));

        $aging = VendorBill::query()->whereIn('project_id', $projectIds)->whereIn('status', ['open', 'partial', 'overdue'])
            ->selectRaw("SUM(CASE WHEN due_date >= date('now') THEN amount - paid_amount ELSE 0 END) as current,
                SUM(CASE WHEN due_date < date('now') AND due_date >= date('now','-30 day') THEN amount - paid_amount ELSE 0 END) as d30,
                SUM(CASE WHEN due_date < date('now','-30 day') THEN amount - paid_amount ELSE 0 END) as d60")
            ->first();

        return Inertia::render('Payables/Index', [
            'bills' => $bills,
            'aging' => $aging,
            'vendors' => Vendor::query()->orderBy('name')->get(['id', 'name']),
            'projects' => Project::query()->orderBy('title')->get(['id', 'code', 'title']),
            'canManage' => $request->user()->can('finance.manage'),
        ]);
    }

    public function store(Request $request, AutoPostingService $posting): RedirectResponse
    {
        abort_unless($request->user()->can('finance.manage'), 403);
        $data = $request->validate([
            'project_id' => ['nullable', 'exists:projects,id'],
            'vendor_id' => ['required', 'exists:vendors,id'],
            'contract_id' => ['nullable', 'exists:contracts,id'],
            'number' => ['required', 'string', 'max:64'],
            'bill_date' => ['required', 'date'],
            'due_date' => ['required', 'date', 'after_or_equal:bill_date'],
            'amount' => ['required', 'numeric', 'min:1'],
            'notes' => ['nullable', 'string'],
        ]);

        $bill = VendorBill::create($data + ['status' => 'open', 'paid_amount' => 0, 'created_by' => $request->user()->id]);
        $posting->postVendorBill($bill);

        return back()->with('success', 'Tagihan vendor dicatat & dijurnal otomatis.');
    }

    public function pay(Request $request, VendorBill $bill, AutoPostingService $posting): RedirectResponse
    {
        abort_unless($request->user()->can('finance.manage'), 403);
        $data = $request->validate([
            'date' => ['required', 'date'],
            'amount' => ['required', 'numeric', 'min:1', 'max:'.$bill->remaining()],
            'cash_account_id' => ['nullable', 'exists:cash_accounts,id'],
            'reference' => ['nullable', 'string', 'max:64'],
        ]);

        $payment = VendorBillPayment::create($data + ['vendor_bill_id' => $bill->id]);
        $paid = (float) $bill->paid_amount + (float) $data['amount'];
        $bill->update([
            'paid_amount' => $paid,
            'status' => $paid >= (float) $bill->amount ? 'paid' : 'partial',
        ]);

        $payment->setRelation('bill', $bill);
        $posting->postVendorBillPayment($payment);

        return back()->with('success', 'Pembayaran hutang dicatat & dijurnal otomatis.');
    }
}
