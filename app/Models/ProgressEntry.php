<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProgressEntry extends Model
{
    protected $fillable = ['rab_item_id', 'percent', 'note', 'reported_by', 'reported_at'];

    protected function casts(): array
    {
        return ['percent' => 'decimal:2', 'reported_at' => 'datetime'];
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(RabItem::class, 'rab_item_id');
    }

    public function reporter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reported_by');
    }
}
