<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\CashAccount;
use App\Models\Invoice;
use App\Models\InvoicePayment;
use App\Models\JournalEntry;
use App\Models\MaterialTransaction;
use App\Models\Transaction;
use App\Models\VendorBill;
use App\Models\VendorBillPayment;

class AutoPostingService
{
    public function __construct(private readonly JournalService $journals) {}

    private function cashCode(?int $cashAccountId): string
    {
        $account = $cashAccountId ? CashAccount::find($cashAccountId) : null;

        return $account && $account->type === 'kas_tunai' ? '1110' : '1120';
    }

    private function expenseCode(?string $costGroup): string
    {
        return match ($costGroup) {
            'upah' => '5200',
            'alat' => '5300',
            'subkon' => '5400',
            'overhead' => '6600',
            default => '5100',
        };
    }

    private function exists(?string $type, int $id): bool
    {
        return JournalEntry::query()->where('reference_type', $type)->where('reference_id', $id)->where('status', 'posted')->exists();
    }

    public function postTransaction(Transaction $txn): ?JournalEntry
    {
        if ($txn->type === 'transfer' || $this->exists('transaction', $txn->id)) {
            return null;
        }

        $date = $txn->date->toDateString();
        $cash = $this->cashCode($txn->cash_account_id);
        $category = $txn->category;

        if ($txn->type === 'masuk') {
            $credit = $category && $category->code === 'IN-DP' ? '2200' : '4100';
            $lines = [
                ['account_code' => $cash, 'debit' => (float) $txn->amount, 'credit' => 0, 'memo' => $txn->description],
                ['account_code' => $credit, 'debit' => 0, 'credit' => (float) $txn->amount, 'memo' => $txn->description],
            ];
        } else {
            $debit = $this->expenseCode($category?->cost_group);
            $lines = [
                ['account_code' => $debit, 'debit' => (float) $txn->amount, 'credit' => 0, 'memo' => $txn->description],
                ['account_code' => $cash, 'debit' => 0, 'credit' => (float) $txn->amount, 'memo' => $txn->description],
            ];
        }

        return $this->journals->create($date, $txn->description, $lines, $txn->project_id, 'transaction', $txn->id, 'posted', $txn->created_by);
    }

    public function postInvoice(Invoice $invoice): ?JournalEntry
    {
        if ($this->exists('invoice', $invoice->id)) {
            return null;
        }

        return $this->journals->create($invoice->issue_date->toDateString(), 'Invoice '.$invoice->number, [
            ['account_code' => '1200', 'debit' => (float) $invoice->subtotal, 'credit' => 0, 'memo' => $invoice->number],
            ['account_code' => '4100', 'debit' => 0, 'credit' => (float) $invoice->subtotal, 'memo' => $invoice->number],
        ], $invoice->project_id, 'invoice', $invoice->id, 'posted');
    }

    public function postInvoicePayment(InvoicePayment $payment): ?JournalEntry
    {
        if ($this->exists('invoice_payment', $payment->id)) {
            return null;
        }

        return $this->journals->create($payment->date->toDateString(), 'Pembayaran invoice', [
            ['account_code' => $this->cashCode($payment->cash_account_id), 'debit' => (float) $payment->amount, 'credit' => 0, 'memo' => $payment->reference],
            ['account_code' => '1200', 'debit' => 0, 'credit' => (float) $payment->amount, 'memo' => $payment->reference],
        ], $payment->invoice?->project_id, 'invoice_payment', $payment->id, 'posted');
    }

    public function postVendorBill(VendorBill $bill): ?JournalEntry
    {
        if ($this->exists('vendor_bill', $bill->id)) {
            return null;
        }

        return $this->journals->create($bill->bill_date->toDateString(), 'Tagihan vendor '.$bill->number, [
            ['account_code' => '5400', 'debit' => (float) $bill->amount, 'credit' => 0, 'memo' => $bill->number],
            ['account_code' => '2100', 'debit' => 0, 'credit' => (float) $bill->amount, 'memo' => $bill->number],
        ], $bill->project_id, 'vendor_bill', $bill->id, 'posted');
    }

    public function postVendorBillPayment(VendorBillPayment $payment): ?JournalEntry
    {
        if ($this->exists('vendor_bill_payment', $payment->id)) {
            return null;
        }

        return $this->journals->create($payment->date->toDateString(), 'Pembayaran hutang vendor', [
            ['account_code' => '2100', 'debit' => (float) $payment->amount, 'credit' => 0, 'memo' => $payment->reference],
            ['account_code' => $this->cashCode($payment->cash_account_id), 'debit' => 0, 'credit' => (float) $payment->amount, 'memo' => $payment->reference],
        ], $payment->bill?->project_id, 'vendor_bill_payment', $payment->id, 'posted');
    }

    public function postMaterialPurchase(MaterialTransaction $mt): ?JournalEntry
    {
        if ($mt->type !== 'purchase' || $mt->amount === null || $this->exists('material_transaction', $mt->id)) {
            return null;
        }

        return $this->journals->create($mt->date->toDateString(), 'Pembelian material', [
            ['account_code' => '1300', 'debit' => (float) $mt->amount, 'credit' => 0, 'memo' => $mt->notes],
            ['account_code' => '1120', 'debit' => 0, 'credit' => (float) $mt->amount, 'memo' => $mt->notes],
        ], $mt->project_id, 'material_transaction', $mt->id, 'posted');
    }
}
