<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class FixedAsset extends Model
{
    protected $fillable = ['code', 'name', 'category', 'acquisition_date', 'acquisition_cost', 'salvage_value', 'useful_life_months', 'method', 'accumulated_depreciation', 'book_value', 'project_id', 'status', 'notes'];

    protected function casts(): array
    {
        return ['acquisition_date' => 'date', 'acquisition_cost' => 'decimal:2', 'salvage_value' => 'decimal:2', 'accumulated_depreciation' => 'decimal:2', 'book_value' => 'decimal:2'];
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function depreciations(): HasMany
    {
        return $this->hasMany(DepreciationEntry::class);
    }

    public function monthlyDepreciation(): float
    {
        $depreciable = (float) $this->acquisition_cost - (float) $this->salvage_value;

        return $this->useful_life_months > 0 ? round($depreciable / $this->useful_life_months, 2) : 0.0;
    }
}
