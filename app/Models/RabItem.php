<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class RabItem extends Model
{
    protected $fillable = [
        'rab_category_id', 'no', 'name', 'spec', 'volume', 'unit', 'unit_price', 'total_price',
        'weight_percent', 'vendor_id', 'sort',
    ];

    protected function casts(): array
    {
        return [
            'volume' => 'decimal:2',
            'unit_price' => 'decimal:2',
            'total_price' => 'decimal:2',
            'weight_percent' => 'decimal:4',
        ];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(RabCategory::class, 'rab_category_id');
    }

    public function vendor(): BelongsTo
    {
        return $this->belongsTo(Vendor::class);
    }

    public function progressEntries(): HasMany
    {
        return $this->hasMany(ProgressEntry::class);
    }

    public function latestProgress(): HasOne
    {
        return $this->hasOne(ProgressEntry::class)->latestOfMany('reported_at');
    }
}
