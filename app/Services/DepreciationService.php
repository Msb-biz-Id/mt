<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\AccountingPeriod;
use App\Models\DepreciationEntry;
use App\Models\FixedAsset;
use Illuminate\Support\Facades\DB;

class DepreciationService
{
    public function __construct(private readonly JournalService $journals) {}

    public function runForPeriod(AccountingPeriod $period, ?int $userId = null): int
    {
        if ($period->isClosed()) {
            throw new \RuntimeException('Periode sudah ditutup.');
        }

        $count = 0;
        foreach (FixedAsset::query()->where('status', 'aktif')->get() as $asset) {
            if ($asset->acquisition_date->toDateString() > $period->end_date->toDateString()) {
                continue;
            }
            if (DepreciationEntry::query()->where('fixed_asset_id', $asset->id)->where('period_id', $period->id)->exists()) {
                continue;
            }

            $amount = min($asset->monthlyDepreciation(), max(0.0, (float) $asset->book_value - (float) $asset->salvage_value));
            if ($amount <= 0) {
                continue;
            }

            DB::transaction(function () use ($asset, $period, $amount, $userId) {
                $entry = $this->journals->create($period->end_date->toDateString(), 'Penyusutan '.$asset->name, [
                    ['account_code' => '6700', 'debit' => $amount, 'credit' => 0, 'memo' => $asset->code],
                    ['account_code' => '1590', 'debit' => 0, 'credit' => $amount, 'memo' => $asset->code],
                ], $asset->project_id, 'depreciation', $asset->id, 'posted', $userId);

                DepreciationEntry::create([
                    'fixed_asset_id' => $asset->id,
                    'period_id' => $period->id,
                    'date' => $period->end_date,
                    'amount' => $amount,
                    'journal_entry_id' => $entry->id,
                ]);

                $asset->increment('accumulated_depreciation', $amount);
                $asset->decrement('book_value', $amount);
            });
            $count++;
        }

        return $count;
    }
}
