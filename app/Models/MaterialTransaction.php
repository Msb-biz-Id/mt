<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MaterialTransaction extends Model
{
    protected $fillable = ['material_id', 'project_id', 'date', 'type', 'qty', 'unit_cost', 'amount', 'rab_item_id', 'vendor_id', 'transaction_id', 'nota_receipt_no', 'status', 'requested_by', 'approved_by', 'notes'];

    protected function casts(): array
    {
        return ['date' => 'date', 'qty' => 'decimal:2', 'unit_cost' => 'decimal:2', 'amount' => 'decimal:2'];
    }

    public function material(): BelongsTo
    {
        return $this->belongsTo(Material::class);
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function requester(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requested_by');
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }
}
