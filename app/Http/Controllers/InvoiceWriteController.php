<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\InvoicePayment;
use App\Models\Project;
use App\Services\ActivityLogger;
use App\Services\AutoPostingService;
use App\Services\DocumentNumberService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class InvoiceWriteController extends Controller
{
    public function store(Request $request, Project $project, DocumentNumberService $numbers, AutoPostingService $posting): RedirectResponse
    {
        abort_unless($request->user()->can('invoice.manage'), 403);
        $data = $request->validate([
            'invoice_type' => ['required', Rule::in(['dp', 'termin', 'pelunasan', 'pengadaan'])],
            'percent' => ['required', 'numeric', 'min:0', 'max:100'],
            'issue_date' => ['required', 'date'],
            'due_date' => ['nullable', 'date', 'after_or_equal:issue_date'],
            'notes' => ['nullable', 'string'],
        ]);

        $base = (float) ($project->rab_total > 0 ? $project->rab_total : $project->hpp_total);
        $subtotal = round($base * (float) $data['percent'] / 100, 2);

        $invoice = Invoice::create([
            'number' => $numbers->invoice(),
            'project_id' => $project->id,
            'client_id' => $project->client_id,
            'invoice_type' => $data['invoice_type'],
            'percent' => $data['percent'],
            'issue_date' => $data['issue_date'],
            'due_date' => $data['due_date'] ?? $data['issue_date'],
            'subtotal' => $subtotal,
            'paid_amount' => 0,
            'status' => 'sent',
            'notes' => $data['notes'] ?? null,
        ]);

        $version = $project->rabVersions()->where('is_approved', true)->with('categories.items')->first();
        if ($version) {
            foreach ($version->categories as $cat) {
                $amount = $base > 0 ? round($subtotal * (float) $cat->items->sum('total_price') / $base, 2) : 0;
                if ($amount > 0) {
                    InvoiceItem::create([
                        'invoice_id' => $invoice->id,
                        'name' => $cat->code.'. '.$cat->name,
                        'volume' => 1,
                        'unit' => 'paket',
                        'unit_price' => $amount,
                        'total_price' => $amount,
                    ]);
                }
            }
        } elseif ($project->hppItems()->exists()) {
            InvoiceItem::create([
                'invoice_id' => $invoice->id,
                'name' => 'Pengadaan '.$project->title,
                'volume' => 1,
                'unit' => 'paket',
                'unit_price' => $subtotal,
                'total_price' => $subtotal,
            ]);
        }

        $posting->postInvoice($invoice);
        app(ActivityLogger::class)->log('invoice.create', 'Invoice dibuat: '.$invoice->number, $invoice, [], $request);

        return back()->with('success', 'Invoice '.$invoice->number.' dibuat & dijurnal otomatis.');
    }

    public function approve(Request $request, Invoice $invoice): RedirectResponse
    {
        abort_unless($request->user()->can('invoice.approve'), 403);
        $invoice->update(['status' => $invoice->status === 'approved' ? 'sent' : 'approved']);

        return back()->with('success', 'Status invoice diperbarui.');
    }

    public function pay(Request $request, Invoice $invoice, AutoPostingService $posting): RedirectResponse
    {
        abort_unless($request->user()->can('payment.record'), 403);
        $remaining = $invoice->remaining();
        $data = $request->validate([
            'date' => ['required', 'date'],
            'amount' => ['required', 'numeric', 'min:1', 'max:'.max(1, $remaining)],
            'reference' => ['nullable', 'string', 'max:64'],
            'cash_account_id' => ['nullable', 'exists:cash_accounts,id'],
        ]);

        $payment = InvoicePayment::create($data + ['invoice_id' => $invoice->id]);
        $paid = (float) $invoice->paid_amount + (float) $data['amount'];
        $invoice->update([
            'paid_amount' => $paid,
            'status' => $paid >= (float) $invoice->subtotal ? 'paid' : 'partial',
        ]);

        $payment->setRelation('invoice', $invoice);
        $posting->postInvoicePayment($payment);
        app(ActivityLogger::class)->log('invoice.payment', 'Pembayaran invoice: '.$invoice->number, $invoice, ['amount' => $payment->amount], $request);

        return back()->with('success', 'Pembayaran invoice dicatat & dijurnal otomatis.');
    }
}
