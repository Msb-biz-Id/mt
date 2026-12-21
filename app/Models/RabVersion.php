<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class RabVersion extends Model
{
    protected $fillable = ['project_id', 'kind', 'version', 'is_approved', 'approved_by', 'total_value', 'fee_percent', 'notes'];

    protected function casts(): array
    {
        return ['is_approved' => 'boolean', 'total_value' => 'decimal:2', 'fee_percent' => 'decimal:2'];
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function categories(): HasMany
    {
        return $this->hasMany(RabCategory::class)->orderBy('sort');
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }
}
