<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\CashAccount;
use App\Models\Transaction;
use Illuminate\Support\Collection;

class CashAccountService
{
    /**
     * @return Collection<int, array<string, mixed>>
     */
    public function balances(): Collection
    {
        $accounts = CashAccount::query()
            ->with(['bankAccount.bank'])
            ->where('is_active', true)
            ->orderBy('name')
            ->get();

        $aggregates = Transaction::query()
            ->selectRaw("cash_account_id,
                SUM(CASE WHEN type = 'masuk' THEN amount ELSE 0 END) as total_in,
                SUM(CASE WHEN type IN ('keluar','transfer') THEN amount ELSE 0 END) as total_out")
            ->groupBy('cash_account_id')
            ->get()
            ->keyBy('cash_account_id');

        return $accounts->map(function (CashAccount $account) use ($aggregates) {
            $agg = $aggregates->get($account->id);
            $in = (float) ($agg->total_in ?? 0);
            $out = (float) ($agg->total_out ?? 0);

            return [
                'id' => $account->id,
                'name' => $account->name,
                'type' => $account->type,
                'bank' => $account->bankAccount?->bank?->short_name,
                'account_number' => $account->bankAccount?->account_number,
                'opening_balance' => (float) $account->opening_balance,
                'total_in' => $in,
                'total_out' => $out,
                'balance' => (float) $account->opening_balance + $in - $out,
            ];
        });
    }

    public function balanceAt(CashAccount $account, ?string $until = null): float
    {
        $query = Transaction::query()->where('cash_account_id', $account->id);
        if ($until) {
            $query->whereDate('date', '<=', $until);
        }
        $in = (float) (clone $query)->where('type', 'masuk')->sum('amount');
        $out = (float) (clone $query)->whereIn('type', ['keluar', 'transfer'])->sum('amount');

        return (float) $account->opening_balance + $in - $out;
    }
}
