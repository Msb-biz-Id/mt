<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\AccountingPeriod;
use App\Models\ChartOfAccount;
use App\Models\JournalEntry;
use Illuminate\Support\Facades\DB;

class ClosingService
{
    public function __construct(private readonly JournalService $journals, private readonly LedgerService $ledger) {}

    /**
     * Tutup periode: buat jurnal penutup laba/rugi ke Laba Ditahan lalu kunci periode.
     */
    public function close(AccountingPeriod $period, ?int $userId = null): JournalEntry
    {
        if ($period->isClosed()) {
            throw new \RuntimeException('Periode sudah ditutup.');
        }

        $start = $period->start_date->toDateString();
        $end = $period->end_date->toDateString();

        $rows = $this->ledger->trialBalance($start, $end)
            ->filter(fn ($r) => in_array($r['type'], ['pendapatan', 'pendapatan_lain', 'hpp', 'beban', 'beban_lain'], true) && abs($r['balance']) > 0.001);

        $lines = [];
        $net = 0.0;
        foreach ($rows as $row) {
            $account = ChartOfAccount::where('code', $row['code'])->firstOrFail();
            $isRevenue = in_array($row['type'], ['pendapatan', 'pendapatan_lain'], true);
            $balance = (float) $row['balance'];
            if ($isRevenue) {
                $lines[] = ['account_code' => $row['code'], 'debit' => $balance, 'credit' => 0, 'memo' => 'Penutup '.$account->name];
                $net += $balance;
            } else {
                $lines[] = ['account_code' => $row['code'], 'debit' => 0, 'credit' => $balance, 'memo' => 'Penutup '.$account->name];
                $net -= $balance;
            }
        }

        if ($net > 0) {
            $lines[] = ['account_code' => '3200', 'debit' => 0, 'credit' => $net, 'memo' => 'Laba ditahan periode '.$period->name];
        } elseif ($net < 0) {
            $lines[] = ['account_code' => '3200', 'debit' => abs($net), 'credit' => 0, 'memo' => 'Rugi periode '.$period->name];
        }

        return DB::transaction(function () use ($period, $userId, $end, $lines) {
            $entry = null;
            if ($lines !== []) {
                $entry = $this->journals->create($end, 'Jurnal penutup '.$period->name, $lines, null, 'period_closing', $period->id, 'posted', $userId);
            }
            $period->update(['status' => 'closed', 'closed_by' => $userId, 'closed_at' => now()]);

            return $entry ?? new JournalEntry(['number' => '-', 'description' => 'Tanpa jurnal penutup']);
        });
    }

    public function reopen(AccountingPeriod $period): void
    {
        $period->update(['status' => 'open', 'closed_by' => null, 'closed_at' => null]);
    }
}
