<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\RecurringExpense;
use App\Models\Transaction;

class RecurringExpenseService
{
    public function __construct(private readonly AutoPostingService $posting) {}

    /**
     * Jalankan transaksi jatuh tempo (dipanggil scheduler harian).
     *
     * @return int jumlah transaksi dibuat
     */
    public function runDue(): int
    {
        $count = 0;
        foreach (RecurringExpense::query()->where('is_active', true)->whereDate('next_run_date', '<=', now())->get() as $item) {
            if (! $item->cash_account_id || ! $item->category_id) {
                continue;
            }
            $txn = Transaction::create([
                'project_id' => $item->project_id,
                'cash_account_id' => $item->cash_account_id,
                'date' => $item->next_run_date,
                'type' => 'keluar',
                'category_id' => $item->category_id,
                'amount' => $item->amount,
                'description' => 'Biaya rutin: '.$item->name,
                'created_by' => null,
                'updated_by' => null,
            ]);
            $this->posting->postTransaction($txn);

            $item->update(['next_run_date' => match ($item->frequency) {
                'weekly' => $item->next_run_date->copy()->addWeek(),
                'yearly' => $item->next_run_date->copy()->addYear(),
                default => $item->next_run_date->copy()->addMonth(),
            }]);
            $count++;
        }

        return $count;
    }
}
