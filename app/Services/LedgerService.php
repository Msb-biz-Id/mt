<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\ChartOfAccount;
use App\Models\JournalEntryLine;
use Illuminate\Support\Collection;

class LedgerService
{
    /**
     * @return Collection<int, array<string, mixed>>
     */
    public function trialBalance(?string $start = null, ?string $end = null): Collection
    {
        $query = JournalEntryLine::query()
            ->join('journal_entries', 'journal_entries.id', '=', 'journal_entry_lines.journal_entry_id')
            ->join('chart_of_accounts', 'chart_of_accounts.id', '=', 'journal_entry_lines.account_id')
            ->where('journal_entries.status', 'posted');

        if ($start) {
            $query->whereDate('journal_entries.date', '>=', $start);
        }
        if ($end) {
            $query->whereDate('journal_entries.date', '<=', $end);
        }

        $rows = $query
            ->selectRaw('chart_of_accounts.id, chart_of_accounts.code, chart_of_accounts.name, chart_of_accounts.type, chart_of_accounts.normal_balance, SUM(journal_entry_lines.debit) as debit, SUM(journal_entry_lines.credit) as credit')
            ->groupBy('chart_of_accounts.id', 'chart_of_accounts.code', 'chart_of_accounts.name', 'chart_of_accounts.type', 'chart_of_accounts.normal_balance')
            ->orderBy('chart_of_accounts.code')
            ->get();

        return $rows->map(function ($row) {
            $debit = (float) $row->debit;
            $credit = (float) $row->credit;

            return [
                'code' => $row->code,
                'name' => $row->name,
                'type' => $row->type,
                'debit' => $debit,
                'credit' => $credit,
                'balance' => $row->normal_balance === 'debit' ? $debit - $credit : $credit - $debit,
            ];
        });
    }

    /**
     * @return array<string, mixed>
     */
    public function incomeStatement(?string $start = null, ?string $end = null): array
    {
        $rows = $this->trialBalance($start, $end);
        $sum = fn (array $types) => (float) $rows->whereIn('type', $types)->sum('balance');

        $pendapatan = $sum(['pendapatan']);
        $hpp = $sum(['hpp']);
        $beban = $sum(['beban']);
        $pendapatanLain = $sum(['pendapatan_lain']);
        $bebanLain = $sum(['beban_lain']);

        return [
            'pendapatan' => $pendapatan,
            'hpp' => $hpp,
            'laba_kotor' => $pendapatan - $hpp,
            'beban' => $beban,
            'laba_operasi' => $pendapatan - $hpp - $beban,
            'pendapatan_lain' => $pendapatanLain,
            'beban_lain' => $bebanLain,
            'laba_bersih' => $pendapatan - $hpp - $beban + $pendapatanLain - $bebanLain,
            'rows' => $rows->whereIn('type', ['pendapatan', 'hpp', 'beban', 'pendapatan_lain', 'beban_lain'])->values(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function balanceSheet(?string $end = null): array
    {
        $rows = $this->trialBalance(null, $end);
        $sum = fn (array $types) => (float) $rows->whereIn('type', $types)->sum('balance');
        $assets = $sum(['aset']);
        $liabilities = $sum(['kewajiban']);
        $equity = $sum(['ekuitas']);
        $profit = $sum(['pendapatan', 'pendapatan_lain']) - $sum(['hpp', 'beban', 'beban_lain']);

        return [
            'aset' => $assets,
            'kewajiban' => $liabilities,
            'ekuitas' => $equity + $profit,
            'laba_berjalan' => $profit,
            'rows' => $rows->whereIn('type', ['aset', 'kewajiban', 'ekuitas'])->values(),
        ];
    }

    /**
     * @return Collection<int, array<string, mixed>>
     */
    public function ledger(ChartOfAccount $account, ?string $start = null, ?string $end = null): Collection
    {
        $query = JournalEntryLine::query()
            ->with('entry:id,number,date,description,status')
            ->where('account_id', $account->id)
            ->whereHas('entry', fn ($q) => $q->where('status', 'posted'));

        if ($start) {
            $query->whereHas('entry', fn ($q) => $q->whereDate('date', '>=', $start));
        }
        if ($end) {
            $query->whereHas('entry', fn ($q) => $q->whereDate('date', '<=', $end));
        }

        return $query->get()->sortBy(fn ($l) => $l->entry->date)->values()->map(fn ($l) => [
            'date' => $l->entry->date->toDateString(),
            'number' => $l->entry->number,
            'description' => $l->entry->description,
            'debit' => (float) $l->debit,
            'credit' => (float) $l->credit,
        ]);
    }
}
