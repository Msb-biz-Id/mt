<?php

declare(strict_types=1);

namespace App\Services;

use App\Exceptions\PeriodClosedException;
use App\Models\AccountingPeriod;
use App\Models\ChartOfAccount;
use App\Models\JournalEntry;
use App\Models\JournalEntryLine;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class JournalService
{
    /**
     * @param  array<int, array{account_code: string, debit?: float, credit?: float, memo?: string|null}>  $lines
     */
    public function create(string $date, string $description, array $lines, ?int $projectId = null, ?string $referenceType = null, ?int $referenceId = null, string $status = 'posted', ?int $userId = null): JournalEntry
    {
        $totalDebit = round(array_sum(array_map(fn ($l) => (float) ($l['debit'] ?? 0), $lines)), 2);
        $totalCredit = round(array_sum(array_map(fn ($l) => (float) ($l['credit'] ?? 0), $lines)), 2);
        if ($totalDebit !== $totalCredit) {
            throw new InvalidArgumentException("Jurnal tidak seimbang: debit {$totalDebit} != kredit {$totalCredit}");
        }

        $period = AccountingPeriod::query()
            ->whereDate('start_date', '<=', $date)
            ->whereDate('end_date', '>=', $date)
            ->first();

        if (! $period) {
            $period = AccountingPeriod::create([
                'name' => substr($date, 0, 7),
                'start_date' => substr($date, 0, 7).'-01',
                'end_date' => date('Y-m-t', strtotime($date)),
                'status' => 'open',
            ]);
        }

        if ($period->isClosed()) {
            throw new PeriodClosedException("Periode {$period->name} sudah ditutup.");
        }

        return DB::transaction(function () use ($date, $description, $lines, $projectId, $referenceType, $referenceId, $status, $userId, $period) {
            $last = JournalEntry::query()->whereYear('date', substr($date, 0, 4))->lockForUpdate()->count();
            $number = sprintf('JE-%s-%05d', substr($date, 0, 4), $last + 1);

            $entry = JournalEntry::create([
                'number' => $number,
                'date' => $date,
                'period_id' => $period->id,
                'description' => $description,
                'reference_type' => $referenceType,
                'reference_id' => $referenceId,
                'project_id' => $projectId,
                'status' => $status,
                'posted_by' => $status === 'posted' ? $userId : null,
                'posted_at' => $status === 'posted' ? now() : null,
                'created_by' => $userId,
            ]);

            $accounts = ChartOfAccount::query()
                ->whereIn('code', array_column($lines, 'account_code'))
                ->get()
                ->keyBy('code');

            foreach ($lines as $line) {
                $account = $accounts->get($line['account_code']);
                if (! $account) {
                    throw new InvalidArgumentException("Akun {$line['account_code']} tidak ditemukan.");
                }
                JournalEntryLine::create([
                    'journal_entry_id' => $entry->id,
                    'account_id' => $account->id,
                    'debit' => (float) ($line['debit'] ?? 0),
                    'credit' => (float) ($line['credit'] ?? 0),
                    'memo' => $line['memo'] ?? null,
                    'project_id' => $projectId,
                ]);
            }

            return $entry;
        });
    }

    public function post(JournalEntry $entry, ?int $userId = null): JournalEntry
    {
        if ($entry->period?->isClosed()) {
            throw new PeriodClosedException('Periode sudah ditutup.');
        }

        $entry->update(['status' => 'posted', 'posted_by' => $userId, 'posted_at' => now()]);

        return $entry;
    }
}
