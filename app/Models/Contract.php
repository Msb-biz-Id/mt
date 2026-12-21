<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Contract extends Model
{
    use SoftDeletes;

    protected $fillable = ['project_id', 'vendor_id', 'kind', 'title', 'total_value', 'fee_percent', 'status', 'approved_at'];

    protected function casts(): array
    {
        return ['total_value' => 'decimal:2', 'fee_percent' => 'decimal:2', 'approved_at' => 'date'];
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function vendor(): BelongsTo
    {
        return $this->belongsTo(Vendor::class);
    }

    public function terms(): HasMany
    {
        return $this->hasMany(ContractTerm::class)->orderBy('sequence');
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }
}
