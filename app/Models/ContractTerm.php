<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ContractTerm extends Model
{
    protected $fillable = ['contract_id', 'sequence', 'name', 'percent', 'amount'];

    protected function casts(): array
    {
        return ['percent' => 'decimal:2', 'amount' => 'decimal:2'];
    }

    public function contract(): BelongsTo
    {
        return $this->belongsTo(Contract::class);
    }
}
