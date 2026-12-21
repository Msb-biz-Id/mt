<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class HppItem extends Model
{
    protected $fillable = ['project_id', 'no', 'name', 'spec', 'qty', 'unit', 'unit_cost', 'total_cost', 'vendor_id', 'contract_id', 'sort'];

    protected function casts(): array
    {
        return ['qty' => 'decimal:2', 'unit_cost' => 'decimal:2', 'total_cost' => 'decimal:2'];
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function vendor(): BelongsTo
    {
        return $this->belongsTo(Vendor::class);
    }
}
