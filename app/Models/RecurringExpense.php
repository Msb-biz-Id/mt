<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RecurringExpense extends Model
{
    protected $fillable = ['name', 'project_id', 'category_id', 'cash_account_id', 'amount', 'frequency', 'day_of_month', 'next_run_date', 'is_active', 'notes'];

    protected function casts(): array
    {
        return ['amount' => 'decimal:2', 'next_run_date' => 'date', 'is_active' => 'boolean'];
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function cashAccount(): BelongsTo
    {
        return $this->belongsTo(CashAccount::class);
    }
}
