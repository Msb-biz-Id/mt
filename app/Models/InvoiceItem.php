<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class InvoiceItem extends Model
{
    protected $fillable = ['invoice_id', 'name', 'volume', 'unit', 'unit_price', 'total_price'];

    protected function casts(): array
    {
        return ['volume' => 'decimal:2', 'unit_price' => 'decimal:2', 'total_price' => 'decimal:2'];
    }

    public function invoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class);
    }
}
