<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BankReconciliation extends Model
{
    protected $fillable = ['bank_account_id', 'period_start', 'period_end', 'statement_balance', 'system_balance', 'status', 'note', 'reconciled_by', 'reconciled_at'];

    protected function casts(): array
    {
        return ['period_start' => 'date', 'period_end' => 'date', 'statement_balance' => 'decimal:2', 'system_balance' => 'decimal:2', 'reconciled_at' => 'datetime'];
    }

    public function bankAccount(): BelongsTo
    {
        return $this->belongsTo(BankAccount::class);
    }
}
