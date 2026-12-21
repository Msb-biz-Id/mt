<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PurchaseOrderItem extends Model
{
    protected $fillable = ['purchase_order_id', 'material_id', 'rab_item_id', 'name', 'qty', 'unit', 'unit_cost', 'total_cost'];

    protected function casts(): array
    {
        return ['qty' => 'decimal:2', 'unit_cost' => 'decimal:2', 'total_cost' => 'decimal:2'];
    }

    public function purchaseOrder(): BelongsTo
    {
        return $this->belongsTo(PurchaseOrder::class);
    }
}
