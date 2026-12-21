<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TimelineItem extends Model
{
    protected $fillable = ['timeline_id', 'rab_item_id', 'name', 'start_date', 'end_date', 'actual_start', 'actual_end', 'weight_percent', 'progress_percent', 'depends_on_item_id', 'sort'];

    protected function casts(): array
    {
        return ['start_date' => 'date', 'end_date' => 'date', 'actual_start' => 'date', 'actual_end' => 'date', 'weight_percent' => 'decimal:2', 'progress_percent' => 'decimal:2'];
    }

    public function timeline(): BelongsTo
    {
        return $this->belongsTo(Timeline::class);
    }
}
