<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PettyCash extends Model
{
    protected $fillable = ['name', 'project_id', 'cash_account_id', 'limit_amount', 'balance', 'is_active'];

    protected function casts(): array
    {
        return ['limit_amount' => 'decimal:2', 'balance' => 'decimal:2', 'is_active' => 'boolean'];
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(PettyCashTransaction::class);
    }
}
