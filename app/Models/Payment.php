<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Payment extends Model
{
    protected $fillable = ['contract_id', 'term_id', 'transaction_id', 'date', 'amount', 'direction', 'reference', 'note'];

    protected function casts(): array
    {
        return ['date' => 'date', 'amount' => 'decimal:2'];
    }

    public function contract(): BelongsTo
    {
        return $this->belongsTo(Contract::class);
    }

    public function term(): BelongsTo
    {
        return $this->belongsTo(ContractTerm::class, 'term_id');
    }
}
